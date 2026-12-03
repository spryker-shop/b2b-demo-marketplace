<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SymfonyScheduler\MessageHandler;

use Pyz\Client\SchedulerStats\SchedulerStatsClientInterface;
use Spryker\Client\Lock\LockClientInterface;
use Spryker\Client\SymfonyScheduler\Message\CommandMessageInterface;
use Spryker\Client\SymfonyScheduler\Message\ScheduledCommandMessage;
use Spryker\Client\SymfonyScheduler\MessageHandler\CommandHandler;
use Spryker\Client\SymfonyScheduler\MessageHandler\LockingCommandHandler;
use Spryker\Client\SymfonyScheduler\Reader\CronJobConfigReaderInterface;
use Spryker\Client\SymfonyScheduler\Reader\JobStateReaderInterface;
use Spryker\Client\SymfonyScheduler\SymfonySchedulerConfig;
use Symfony\Component\Lock\Exception\ExceptionInterface as LockExceptionInterface;

/**
 * ptest: counts runs skipped because the previous run still holds the job lock, and passes the
 * queue time and origin of the scheduled message to the recording command handler.
 */
class StatsAwareLockingCommandHandler extends LockingCommandHandler
{
    public function __construct(
        CommandHandler $commandHandler,
        LockClientInterface $lockClient,
        JobStateReaderInterface $jobStateReader,
        CronJobConfigReaderInterface $cronJobConfigReader,
        SymfonySchedulerConfig $symfonySchedulerConfig,
        protected SchedulerStatsClientInterface $schedulerStatsClient
    ) {
        parent::__construct($commandHandler, $lockClient, $jobStateReader, $cronJobConfigReader, $symfonySchedulerConfig);
    }

    /**
     * Same flow as the parent, with a skip counter where the lock is busy.
     */
    public function __invoke(ScheduledCommandMessage $scheduledCommandMessage): ?string
    {
        $name = $scheduledCommandMessage->getName();

        if ($this->jobStateReader->isJobDisabled($name)) {
            return null;
        }

        if ($this->cronJobConfigReader->isLockDisabled($name)) {
            return $this->runCommand($scheduledCommandMessage);
        }

        $lock = $this->lockClient->createLock(
            sprintf(static::LOCK_RESOURCE_PATTERN, $name),
            $this->symfonySchedulerConfig->getJobExecutionLockTtl(),
        );

        try {
            $isLockAcquired = $lock->acquire();
        } catch (LockExceptionInterface) {
            $this->schedulerStatsClient->countSkippedExecution($name);

            return null;
        }

        if (!$isLockAcquired) {
            $this->schedulerStatsClient->countSkippedExecution($name);

            return null;
        }

        try {
            return $this->runCommand($scheduledCommandMessage);
        } finally {
            $this->releaseQuietly($lock, $scheduledCommandMessage);
        }
    }

    protected function mapToCommandMessage(ScheduledCommandMessage $scheduledCommandMessage): CommandMessageInterface
    {
        if ($this->commandHandler instanceof StatsRecordingCommandHandler) {
            $this->commandHandler->setNextTrigger(
                $scheduledCommandMessage->getTriggeredAt(),
                $scheduledCommandMessage->getOrigin(),
            );
        }

        return parent::mapToCommandMessage($scheduledCommandMessage);
    }
}
