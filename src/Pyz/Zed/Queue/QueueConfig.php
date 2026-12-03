<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\Queue;

use Generated\Shared\Transfer\RabbitMqConsumerOptionTransfer;
use Predis\Client as PredisClient;
use Spryker\Shared\Config\Config;
use Spryker\Shared\Event\EventConstants;
use Spryker\Shared\Log\LogConstants;
use Spryker\Shared\Queue\QueueConfig as SharedQueueConfig;
use Spryker\Shared\Queue\QueueConstants;
use Spryker\Shared\StorageRedis\StorageRedisConstants;
use Spryker\Zed\Queue\QueueConfig as SprykerQueueConfig;
use Throwable;

class QueueConfig extends SprykerQueueConfig
{
    /**
     * @var string
     */
    public const RABBITMQ = 'rabbitmq';

    /**
     * ptest PoC: Valkey key with the global worker process limit (integer).
     *
     * @var string
     */
    protected const PTEST_KEY_MAX_PROCESSES = 'ptest:queue:max_processes';

    /**
     * ptest PoC: Valkey key with per-queue worker limits, JSON map like {"publish.page_product_abstract":4}.
     *
     * @var string
     */
    protected const PTEST_KEY_MAX_WORKERS = 'ptest:queue:max_workers';

    /**
     * @var array<string, string|null>|null
     */
    protected static ?array $ptestLimits = null;

    /**
     * ptest PoC: the limit is read once per process. queue:worker:start restarts about every 60 s,
     * so a new value in Valkey applies within a minute, without a deploy or a task restart.
     */
    public function getQueueWorkerMaxProcesses(): int
    {
        $maxProcesses = (int)($this->getPtestLimits()[static::PTEST_KEY_MAX_PROCESSES] ?? 0);

        return $maxProcesses > 0 ? $maxProcesses : parent::getQueueWorkerMaxProcesses();
    }

    /**
     * ptest PoC: merges per-queue worker limits from Valkey over the configured adapter configuration.
     *
     * @return array<string, mixed>
     */
    public function getQueueAdapterConfiguration(): array
    {
        $adapterConfiguration = parent::getQueueAdapterConfiguration();
        $maxWorkers = json_decode((string)($this->getPtestLimits()[static::PTEST_KEY_MAX_WORKERS] ?? ''), true);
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
     * Reads both limit keys from the storage Valkey once per process. Any failure falls back to the static config.
     *
     * @return array<string, string|null>
     */
    protected function getPtestLimits(): array
    {
        if (static::$ptestLimits !== null) {
            return static::$ptestLimits;
        }

        static::$ptestLimits = [];
        // Config::hasValue() does not load the config, so it is false in a fresh process; get() loads it.
        if (PHP_SAPI !== 'cli' || !Config::get(StorageRedisConstants::STORAGE_REDIS_HOST, null)) {
            return static::$ptestLimits;
        }

        try {
            $client = new PredisClient(array_filter([
                'scheme' => Config::get(StorageRedisConstants::STORAGE_REDIS_SCHEME, 'tcp'),
                'host' => Config::get(StorageRedisConstants::STORAGE_REDIS_HOST),
                'port' => Config::get(StorageRedisConstants::STORAGE_REDIS_PORT, 6379),
                'username' => Config::get(StorageRedisConstants::STORAGE_REDIS_USER, null) ?: null,
                'password' => Config::get(StorageRedisConstants::STORAGE_REDIS_PASSWORD, null) ?: null,
                'database' => (int)Config::get(StorageRedisConstants::STORAGE_REDIS_DATABASE, 0),
                'timeout' => 0.5,
                'read_write_timeout' => 0.5,
            ], static fn ($value): bool => $value !== null), (array)Config::get(StorageRedisConstants::STORAGE_REDIS_CONNECTION_OPTIONS, []));
            $values = $client->mget([static::PTEST_KEY_MAX_PROCESSES, static::PTEST_KEY_MAX_WORKERS]);
            static::$ptestLimits = [
                static::PTEST_KEY_MAX_PROCESSES => $values[0] ?? null,
                static::PTEST_KEY_MAX_WORKERS => $values[1] ?? null,
            ];
            $client->disconnect();
        } catch (Throwable $throwable) {
            static::$ptestLimits = [];
        }

        return static::$ptestLimits;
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
