<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\Queue;

use Generated\Shared\Transfer\RabbitMqConsumerOptionTransfer;
use Pyz\Shared\PtestTuning\PtestTuning;
use Spryker\Shared\Config\Config;
use Spryker\Shared\Event\EventConstants;
use Spryker\Shared\Log\LogConstants;
use Spryker\Shared\Queue\QueueConfig as SharedQueueConfig;
use Spryker\Shared\Queue\QueueConstants;
use Spryker\Zed\Queue\QueueConfig as SprykerQueueConfig;

class QueueConfig extends SprykerQueueConfig
{
    /**
     * @var string
     */
    public const RABBITMQ = 'rabbitmq';

    /**
     * ptest PoC: worker process limit from Valkey, see PtestTuning.
     */
    public function getQueueWorkerMaxProcesses(): int
    {
        return PtestTuning::getPositiveInt(PtestTuning::KEY_MAX_PROCESSES) ?? parent::getQueueWorkerMaxProcesses();
    }

    /**
     * ptest PoC: DynamicOrderQueueProcessingStrategy ignores CONFIG_MAX_WORKER_NUMBER and hands one queue
     * out up to this many times in a row.
     */
    public function getProcessingLimitOfProcessesPerQueue(): int
    {
        return PtestTuning::getPositiveInt(PtestTuning::KEY_LIMIT_PER_QUEUE) ?? parent::getProcessingLimitOfProcessesPerQueue();
    }

    /**
     * ptest PoC: the worker starts at most one process per loop and then sleeps this long, so it caps the start rate.
     */
    public function getDelayWhenQueueIsNotEmptyMilliseconds(): int
    {
        return PtestTuning::getPositiveInt(PtestTuning::KEY_DELAY_MS) ?? parent::getDelayWhenQueueIsNotEmptyMilliseconds();
    }

    /**
     * ptest PoC: capped at 240 s, below the 300 s scheduler process timeout and the 360 s job lock.
     *
     * @return int
     */
    public function getQueueWorkerMaxThreshold()
    {
        $maxThreshold = PtestTuning::getPositiveInt(PtestTuning::KEY_MAX_THRESHOLD);

        return $maxThreshold !== null ? min($maxThreshold, 240) : parent::getQueueWorkerMaxThreshold();
    }

    /**
     * ptest PoC: merges per-queue worker limits from Valkey over the configured adapter configuration.
     *
     * @return array<string, mixed>
     */
    public function getQueueAdapterConfiguration(): array
    {
        $adapterConfiguration = parent::getQueueAdapterConfiguration();
        $maxWorkers = json_decode((string)PtestTuning::get(PtestTuning::KEY_MAX_WORKERS), true);
        if (!is_array($maxWorkers)) {
            return $adapterConfiguration;
        }

        $defaultConfiguration = $this->getDefaultQueueAdapterConfiguration();
        foreach ($maxWorkers as $queueName => $maxWorkerNumber) {
            if (!is_string($queueName) || (int)$maxWorkerNumber < 1) {
                continue;
            }
            $adapterConfiguration[$queueName] = array_merge(
                $adapterConfiguration[$queueName] ?? $defaultConfiguration,
                [SharedQueueConfig::CONFIG_MAX_WORKER_NUMBER => (int)$maxWorkerNumber],
            );
        }

        return $adapterConfiguration;
    }

    /**
     * @return array<int>
     */
    public function getSignalsForGracefulWorkerShutdown(): array
    {
        return [
            static::SIGINT,
            static::SIGQUIT,
            static::SIGABRT,
            static::SIGTERM,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getQueueReceiverOptions(): array
    {
        return [
            QueueConstants::QUEUE_DEFAULT_RECEIVER => [
                static::RABBITMQ => $this->getRabbitMqQueueConsumerOptions(),
            ],
            EventConstants::EVENT_QUEUE => [
                static::RABBITMQ => $this->getRabbitMqQueueConsumerOptions(),
            ],
            Config::get(LogConstants::LOG_QUEUE_NAME) => [
                static::RABBITMQ => $this->getRabbitMqQueueConsumerOptions(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getMessageCheckOptions(): array
    {
        return [
            QueueConstants::QUEUE_WORKER_MESSAGE_CHECK_OPTION => [
                static::RABBITMQ => $this->getRabbitMqQueueMessageCheckOptions(),
            ],
        ];
    }

    protected function getRabbitMqQueueMessageCheckOptions(): RabbitMqConsumerOptionTransfer
    {
        $queueOptionTransfer = $this->getRabbitMqQueueConsumerOptions();
        $queueOptionTransfer->setRequeueOnReject(true);

        return $queueOptionTransfer;
    }

    protected function getRabbitMqQueueConsumerOptions(): RabbitMqConsumerOptionTransfer
    {
        $queueOptionTransfer = new RabbitMqConsumerOptionTransfer();
        $queueOptionTransfer->setConsumerExclusive(false);
        $queueOptionTransfer->setNoWait(false);

        return $queueOptionTransfer;
    }

    public function isResourceAwareQueueWorkerEnabled(): bool
    {
        return true;
    }

    public function isReducedSyncQueueScanEnabled(): bool
    {
        return true;
    }
}
