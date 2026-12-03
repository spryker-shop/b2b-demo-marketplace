<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats\Storage;

use Predis\Client as PredisClient;
use Pyz\Client\SchedulerStats\SchedulerStatsConfig;
use Spryker\Shared\Config\Config;
use Spryker\Shared\StorageRedis\StorageRedisConstants;
use Throwable;

/**
 * Keeps scheduler execution stats in the storage Valkey (ptest only).
 *
 * Keys, all under the `ptest:sched:` prefix:
 * - `x:<id>` hash: one execution with its output tail.
 * - `j:<job>` sorted set by start time: `id|durationMs|status|exitCode|waitMs|peakMemoryMb|origin`.
 * - `all` sorted set by start time: `id|job|durationMs|status`.
 * - `h:<YmdH>` hash of per-hour counters: `<job>|n`, `<job>|err`, `<job>|ms`, `<job>|skip`.
 * - `run` sorted set by start time: executions in progress.
 * - `jobs` set: every job name seen.
 *
 * Every call is fail-open: a Valkey problem must never break a scheduled job or the page.
 */
class SchedulerStatsStorage
{
    public const string STATUS_RUNNING = 'running';

    public const string STATUS_SUCCESS = 'success';

    public const string STATUS_ERROR = 'error';

    protected const string PREFIX = 'ptest:sched:';

    protected const string FIELD_SEPARATOR = '|';

    protected ?PredisClient $client = null;

    public function __construct(protected SchedulerStatsConfig $config)
    {
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    public function saveStarted(array $execution): void
    {
        $this->safely(function (PredisClient $client) use ($execution): void {
            $client->pipeline(function ($pipe) use ($execution): void {
                $pipe->hmset($this->key('x:' . $execution['id']), $execution);
                $pipe->expire($this->key('x:' . $execution['id']), $this->config->getExecutionTtlSeconds());
                $pipe->zadd($this->key('run'), [$this->buildRunningMember($execution) => (float)$execution['startedAt']]);
                $pipe->sadd($this->key('jobs'), [(string)$execution['job']]);
            });
        });
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    public function saveFinished(array $execution): void
    {
        $this->safely(function (PredisClient $client) use ($execution): void {
            $job = (string)$execution['job'];
            $startedAt = (float)$execution['startedAt'];
            $hourKey = $this->key('h:' . gmdate('YmdH', (int)$startedAt));
            $jobKey = $this->key('j:' . $job);

            $client->pipeline(function ($pipe) use ($execution, $job, $startedAt, $hourKey, $jobKey): void {
                $pipe->hmset($this->key('x:' . $execution['id']), $execution);
                $pipe->expire($this->key('x:' . $execution['id']), $this->config->getExecutionTtlSeconds());
                $pipe->zrem($this->key('run'), $this->buildRunningMember($execution));
                $pipe->sadd($this->key('jobs'), [$job]);

                $pipe->zadd($jobKey, [$this->buildJobMember($execution) => $startedAt]);
                $pipe->zremrangebyrank($jobKey, 0, -$this->config->getMaxExecutionsPerJob() - 1);
                $pipe->expire($jobKey, $this->config->getCounterTtlSeconds());

                $allKey = $this->key('all');
                $pipe->zadd($allKey, [$this->buildAllMember($execution) => $startedAt]);
                $pipe->zremrangebyrank($allKey, 0, -$this->config->getMaxExecutionsTotal() - 1);

                $pipe->hincrby($hourKey, $job . '|n', 1);
                $pipe->hincrby($hourKey, $job . '|ms', (int)$execution['durationMs']);
                if ($execution['status'] !== static::STATUS_SUCCESS) {
                    $pipe->hincrby($hourKey, $job . '|err', 1);
                }
                $pipe->expire($hourKey, $this->config->getCounterTtlSeconds());
            });
        });
    }

    public function countSkipped(string $job): void
    {
        $this->safely(function (PredisClient $client) use ($job): void {
            $hourKey = $this->key('h:' . gmdate('YmdH'));
            $client->pipeline(function ($pipe) use ($job, $hourKey): void {
                $pipe->hincrby($hourKey, $job . '|skip', 1);
                $pipe->expire($hourKey, $this->config->getCounterTtlSeconds());
                $pipe->sadd($this->key('jobs'), [$job]);
            });
        });
    }

    /**
     * @return array<string>
     */
    public function getJobNames(): array
    {
        $names = $this->safely(fn (PredisClient $client): array => $client->smembers($this->key('jobs'))) ?? [];
        sort($names);

        return $names;
    }

    /**
     * @param array<string> $jobs
     *
     * @return array<string, array<int, array<string, mixed>>> Job name => executions, oldest first.
     */
    public function getJobExecutionsSince(array $jobs, float $since): array
    {
        if ($jobs === []) {
            return [];
        }

        $result = $this->safely(function (PredisClient $client) use ($jobs, $since): array {
            return $client->pipeline(function ($pipe) use ($jobs, $since): void {
                foreach ($jobs as $job) {
                    $pipe->zrangebyscore($this->key('j:' . $job), $since, '+inf', ['withscores' => true]);
                }
            });
        }) ?? [];

        $executionsByJob = [];
        foreach (array_values($jobs) as $index => $job) {
            $executionsByJob[$job] = [];
            foreach (($result[$index] ?? []) as $member => $score) {
                $executionsByJob[$job][] = $this->parseJobMember((string)$member, (float)$score);
            }
        }

        return $executionsByJob;
    }

    /**
     * @return array<int, array<string, mixed>> Newest first.
     */
    public function getRecentExecutions(int $limit, ?string $job = null): array
    {
        $key = $job === null ? $this->key('all') : $this->key('j:' . $job);
        $members = $this->safely(
            fn (PredisClient $client): array => $client->zrevrange($key, 0, $limit - 1, ['withscores' => true]),
        ) ?? [];

        $executions = [];
        foreach ($members as $member => $score) {
            $executions[] = $job === null
                ? $this->parseAllMember((string)$member, (float)$score)
                : ['job' => $job] + $this->parseJobMember((string)$member, (float)$score);
        }

        return $executions;
    }

    /**
     * @return array<int, array<string, mixed>> Oldest first.
     */
    public function getRunningExecutions(): array
    {
        $members = $this->safely(
            fn (PredisClient $client): array => $client->zrange($this->key('run'), 0, -1, ['withscores' => true]),
        ) ?? [];

        $executions = [];
        foreach ($members as $member => $score) {
            [$id, $job, $worker] = array_pad(explode(static::FIELD_SEPARATOR, (string)$member, 3), 3, '');
            $executions[] = ['id' => $id, 'job' => $job, 'worker' => $worker, 'startedAt' => (float)$score];
        }

        return $executions;
    }

    public function removeStaleRunning(float $olderThan): void
    {
        $this->safely(fn (PredisClient $client) => $client->zremrangebyscore($this->key('run'), '-inf', $olderThan));
    }

    /**
     * @param array<string> $hours `YmdH` buckets.
     *
     * @return array<string, array<string, int>> Hour => counter field => value.
     */
    public function getHourlyCounters(array $hours): array
    {
        $result = $this->safely(function (PredisClient $client) use ($hours): array {
            return $client->pipeline(function ($pipe) use ($hours): void {
                foreach ($hours as $hour) {
                    $pipe->hgetall($this->key('h:' . $hour));
                }
            });
        }) ?? [];

        $counters = [];
        foreach (array_values($hours) as $index => $hour) {
            $counters[$hour] = array_map('intval', (array)($result[$index] ?? []));
        }

        return $counters;
    }

    /**
     * @return array<string, string>|null
     */
    public function getExecution(string $id): ?array
    {
        $execution = $this->safely(fn (PredisClient $client): array => $client->hgetall($this->key('x:' . $id)));

        return $execution ?: null;
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    protected function buildRunningMember(array $execution): string
    {
        return implode(static::FIELD_SEPARATOR, [$execution['id'], $execution['job'], $execution['worker']]);
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    protected function buildJobMember(array $execution): string
    {
        return implode(static::FIELD_SEPARATOR, [
            $execution['id'],
            (int)$execution['durationMs'],
            $execution['status'],
            $execution['exitCode'] ?? '',
            $execution['waitMs'] ?? '',
            (int)round((int)$execution['peakMemoryBytes'] / 1048576),
            $execution['origin'] ?? '',
        ]);
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    protected function buildAllMember(array $execution): string
    {
        return implode(static::FIELD_SEPARATOR, [
            $execution['id'],
            $execution['job'],
            (int)$execution['durationMs'],
            $execution['status'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function parseJobMember(string $member, float $startedAt): array
    {
        [$id, $durationMs, $status, $exitCode, $waitMs, $peakMemoryMb, $origin] = array_pad(explode(static::FIELD_SEPARATOR, $member), 7, '');

        return [
            'id' => $id,
            'startedAt' => $startedAt,
            'durationMs' => (int)$durationMs,
            'status' => $status,
            'exitCode' => $exitCode === '' ? null : (int)$exitCode,
            'waitMs' => $waitMs === '' ? null : (int)$waitMs,
            'peakMemoryMb' => (int)$peakMemoryMb,
            'origin' => $origin,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function parseAllMember(string $member, float $startedAt): array
    {
        [$id, $job, $durationMs, $status] = array_pad(explode(static::FIELD_SEPARATOR, $member), 4, '');

        return [
            'id' => $id,
            'job' => $job,
            'startedAt' => $startedAt,
            'durationMs' => (int)$durationMs,
            'status' => $status,
        ];
    }

    protected function key(string $suffix): string
    {
        return static::PREFIX . $suffix;
    }

    /**
     * @param callable(\Predis\Client): mixed $callback
     */
    protected function safely(callable $callback): mixed
    {
        try {
            $client = $this->getClient();

            return $client === null ? null : $callback($client);
        } catch (Throwable) {
            return null;
        }
    }

    protected function getClient(): ?PredisClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        // Config::hasValue() does not load the config, Config::get() does.
        if (!Config::get(StorageRedisConstants::STORAGE_REDIS_HOST, null)) {
            return null;
        }

        $this->client = new PredisClient(array_filter([
            'scheme' => Config::get(StorageRedisConstants::STORAGE_REDIS_SCHEME, 'tcp'),
            'host' => Config::get(StorageRedisConstants::STORAGE_REDIS_HOST),
            'port' => Config::get(StorageRedisConstants::STORAGE_REDIS_PORT, 6379),
            'username' => Config::get(StorageRedisConstants::STORAGE_REDIS_USER, null) ?: null,
            'password' => Config::get(StorageRedisConstants::STORAGE_REDIS_PASSWORD, null) ?: null,
            'database' => (int)Config::get(StorageRedisConstants::STORAGE_REDIS_DATABASE, 0),
            'timeout' => $this->config->getConnectionTimeoutSeconds(),
            'read_write_timeout' => $this->config->getConnectionTimeoutSeconds(),
        ], static fn ($value): bool => $value !== null), (array)Config::get(StorageRedisConstants::STORAGE_REDIS_CONNECTION_OPTIONS, []));

        return $this->client;
    }
}
