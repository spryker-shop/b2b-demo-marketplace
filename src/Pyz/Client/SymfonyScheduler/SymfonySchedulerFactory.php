<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SymfonyScheduler;

use Pyz\Client\SchedulerStats\SchedulerStatsClientInterface;
use Pyz\Client\SymfonyScheduler\MessageHandler\StatsAwareLockingCommandHandler;
use Pyz\Client\SymfonyScheduler\MessageHandler\StatsRecordingCommandHandler;
use Spryker\Client\SymfonyScheduler\MessageHandler\CommandHandler;
use Spryker\Client\SymfonyScheduler\MessageHandler\LockingCommandHandler;
use Spryker\Client\SymfonyScheduler\SymfonySchedulerFactory as SprykerSymfonySchedulerFactory;

/**
 * ptest: records every scheduler execution in the scheduler stats.
 */
class SymfonySchedulerFactory extends SprykerSymfonySchedulerFactory
{
    protected const int MAX_OUTPUT_BYTES = 32768;

    public function createCommandHandler(): CommandHandler
    {
        return new StatsRecordingCommandHandler(
            $this->createJobStatusWriter(),
            $this->createJobStateReader(),
            $this->getSchedulerStatsClient(),
            static::MAX_OUTPUT_BYTES,
        );
    }

    public function createLockingCommandHandler(): LockingCommandHandler
    {
        return new StatsAwareLockingCommandHandler(
            $this->createCommandHandler(),
            $this->getLockClient(),
            $this->createJobStateReader(),
            $this->createCronJobConfigReader(),
            $this->getConfig(),
            $this->getSchedulerStatsClient(),
        );
    }

    public function getSchedulerStatsClient(): SchedulerStatsClientInterface
    {
        return $this->getProvidedDependency(SymfonySchedulerDependencyProvider::CLIENT_SCHEDULER_STATS);
    }
}
