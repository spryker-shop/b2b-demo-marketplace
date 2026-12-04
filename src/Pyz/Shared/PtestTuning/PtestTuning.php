<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Shared\PtestTuning;

use Predis\Client as PredisClient;
use Spryker\Shared\Config\Config;
use Spryker\Shared\StorageRedis\StorageRedisConstants;
use Throwable;

/**
 * ptest PoC: runtime tuning values kept in the storage Valkey, so P&S worker settings change without a deploy.
 *
 * All keys are read with one MGET, once per CLI process. queue:worker:start restarts about every 90 s and
 * every queue:task:start is a new process, so a new value applies within a worker cycle.
 * Any failure, a missing key or a non-CLI process returns null, and the caller keeps its static config.
 */
class PtestTuning
{
    /**
     * Global worker process limit (integer).
     *
     * @var string
     */
    public const KEY_MAX_PROCESSES = 'ptest:queue:max_processes';

    /**
     * Per-queue worker limits, JSON map like {"publish.page_product_abstract":4}.
     * Note: DynamicOrderQueueProcessingStrategy ignores these; see KEY_LIMIT_PER_QUEUE.
     *
     * @var string
     */
    public const KEY_MAX_WORKERS = 'ptest:queue:max_workers';

    /**
     * How many times in a row DynamicOrderQueueProcessingStrategy hands out one queue (integer).
     *
     * @var string
     */
    public const KEY_LIMIT_PER_QUEUE = 'ptest:queue:limit_per_queue';

    /**
     * Sleep of the worker loop after each process start while processes run, in ms (integer).
     * The worker starts at most one process per loop, so this caps the start rate.
     *
     * @var string
     */
    public const KEY_DELAY_MS = 'ptest:queue:delay_ms';

    /**
     * Seconds the worker keeps starting processes before it waits for its children and exits (integer).
     *
     * @var string
     */
    public const KEY_MAX_THRESHOLD = 'ptest:queue:max_threshold';

    /**
     * Messages one event queue task takes per run (integer).
     *
     * @var string
     */
    public const KEY_EVENT_CHUNK = 'ptest:event:chunk';

    /**
     * @var array<string>
     */
    protected const KEYS = [
        self::KEY_MAX_PROCESSES,
        self::KEY_MAX_WORKERS,
        self::KEY_LIMIT_PER_QUEUE,
        self::KEY_DELAY_MS,
        self::KEY_MAX_THRESHOLD,
        self::KEY_EVENT_CHUNK,
    ];

    /**
     * @var array<string, string|null>|null
     */
    protected static ?array $values = null;

    public static function get(string $key): ?string
    {
        if (static::$values === null) {
            static::$values = static::load();
        }

        $value = static::$values[$key] ?? null;

        return $value === null || $value === '' ? null : (string)$value;
    }

    /**
     * Returns the positive integer value of the key, or null.
     */
    public static function getPositiveInt(string $key): ?int
    {
        $value = (int)static::get($key);

        return $value > 0 ? $value : null;
    }

    /**
     * @return array<string, string|null>
     */
    protected static function load(): array
    {
        // Config::hasValue() does not load the config, so it is false in a fresh process; get() loads it.
        if (PHP_SAPI !== 'cli' || !Config::get(StorageRedisConstants::STORAGE_REDIS_HOST, null)) {
            return [];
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
            $values = array_combine(static::KEYS, array_pad((array)$client->mget(static::KEYS), count(static::KEYS), null));
            $client->disconnect();

            return $values;
        } catch (Throwable) {
            return [];
        }
    }
}
