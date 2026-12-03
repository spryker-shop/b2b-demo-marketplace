<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats\Reader;

use Pyz\Client\SchedulerStats\SchedulerStatsConfig;
use Pyz\Client\SchedulerStats\Storage\SchedulerStatsStorage;

class SchedulerStatsReader
{
    protected const int HOURS_IN_CHART = 48;

    protected const int DAYS_IN_TABLE = 7;

    public function __construct(
        protected SchedulerStatsStorage $storage,
        protected SchedulerStatsConfig $config
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(int $windowSeconds, ?string $job, int $recentLimit): array
    {
        $now = microtime(true);
        $jobs = $this->storage->getJobNames();
        $hours = $this->getHourBuckets((int)$now, static::DAYS_IN_TABLE * 24);
        $counters = $this->storage->getHourlyCounters($hours);

        $this->storage->removeStaleRunning($now - $this->config->getStaleRunningSeconds());

        return [
            'generatedAt' => $now,
            'windowSeconds' => $windowSeconds,
            'jobs' => $jobs,
            'summary' => $this->buildSummary($jobs, $now - $windowSeconds, $counters, $windowSeconds, (int)$now),
            'running' => $this->buildRunning($now),
            'hourly' => $this->buildHourly(array_slice($counters, -static::HOURS_IN_CHART, null, true), $job),
            'daily' => $this->buildDaily($counters, $job),
            'recent' => $this->storage->getRecentExecutions($recentLimit, $job),
        ];
    }

    /**
     * @param array<string> $jobs
     * @param array<string, array<string, int>> $counters
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildSummary(array $jobs, float $since, array $counters, int $windowSeconds, int $now): array
    {
        $executionsByJob = $this->storage->getJobExecutionsSince($jobs, $since);
        $skipsByJob = $this->sumSkips($counters, $windowSeconds, $now);
        $windowBusyMs = 0;
        $rows = [];

        foreach ($jobs as $job) {
            $executions = $executionsByJob[$job] ?? [];
            $durations = array_column($executions, 'durationMs');
            sort($durations);
            $waits = array_filter(array_column($executions, 'waitMs'), static fn ($wait): bool => $wait !== null);
            $last = $executions === [] ? null : $executions[count($executions) - 1];
            $totalMs = array_sum($durations);
            $windowBusyMs += $totalMs;

            $rows[] = [
                'job' => $job,
                'runs' => count($executions),
                'errors' => count(array_filter($executions, static fn (array $execution): bool => $execution['status'] !== SchedulerStatsStorage::STATUS_SUCCESS)),
                'skips' => $skipsByJob[$job] ?? 0,
                'avgMs' => $durations === [] ? null : (int)round($totalMs / count($durations)),
                'p50Ms' => $this->percentile($durations, 0.5),
                'p95Ms' => $this->percentile($durations, 0.95),
                'maxMs' => $durations === [] ? null : max($durations),
                'totalMs' => $totalMs,
                'avgWaitMs' => $waits === [] ? null : (int)round(array_sum($waits) / count($waits)),
                'maxMemoryMb' => $executions === [] ? null : max(array_column($executions, 'peakMemoryMb')),
                'runsPerHour' => round(count($executions) / max($windowSeconds / 3600, 1 / 60), 1),
                'last' => $last,
            ];
        }

        foreach ($rows as &$row) {
            $row['busyShare'] = $windowBusyMs > 0 ? round($row['totalMs'] / $windowBusyMs * 100, 1) : 0.0;
        }
        unset($row);

        usort($rows, static fn (array $a, array $b): int => $b['totalMs'] <=> $a['totalMs'] ?: strcmp($a['job'], $b['job']));

        return $rows;
    }

    /**
     * Skips are only kept as hourly counters, so the window is rounded up to whole hours.
     *
     * @param array<string, array<string, int>> $counters
     *
     * @return array<string, int>
     */
    protected function sumSkips(array $counters, int $windowSeconds, int $now): array
    {
        $hours = array_flip($this->getHourBuckets($now, (int)ceil($windowSeconds / 3600)));
        $skips = [];

        foreach ($counters as $hour => $fields) {
            if (!isset($hours[$hour])) {
                continue;
            }
            foreach ($fields as $field => $value) {
                if (str_ends_with($field, '|skip')) {
                    $job = substr($field, 0, -5);
                    $skips[$job] = ($skips[$job] ?? 0) + $value;
                }
            }
        }

        return $skips;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildRunning(float $now): array
    {
        $running = $this->storage->getRunningExecutions();

        foreach ($running as &$execution) {
            $execution['elapsedMs'] = (int)round(($now - $execution['startedAt']) * 1000);
        }
        unset($execution);

        return $running;
    }

    /**
     * @param array<string, array<string, int>> $counters
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildHourly(array $counters, ?string $job): array
    {
        $rows = [];

        foreach ($counters as $hour => $fields) {
            $totals = $this->sumFields($fields, $job);
            $rows[] = ['hour' => (string)$hour, 'label' => substr((string)$hour, 6, 2) . '.' . substr((string)$hour, 4, 2) . ' ' . substr((string)$hour, 8, 2) . ':00'] + $totals;
        }

        return $rows;
    }

    /**
     * @param array<string, array<string, int>> $counters
     *
     * @return array<int, array<string, mixed>> Newest day first.
     */
    protected function buildDaily(array $counters, ?string $job): array
    {
        $days = [];

        foreach ($counters as $hour => $fields) {
            $day = substr((string)$hour, 0, 8);
            $totals = $this->sumFields($fields, $job);
            $days[$day] ??= ['n' => 0, 'err' => 0, 'ms' => 0, 'skip' => 0];
            foreach ($totals as $field => $value) {
                $days[$day][$field] += $value;
            }
        }

        krsort($days);
        $rows = [];
        foreach ($days as $day => $totals) {
            $rows[] = [
                'day' => substr((string)$day, 0, 4) . '-' . substr((string)$day, 4, 2) . '-' . substr((string)$day, 6, 2),
                'avgMs' => $totals['n'] > 0 ? (int)round($totals['ms'] / $totals['n']) : null,
            ] + $totals;
        }

        return $rows;
    }

    /**
     * @param array<string, int> $fields
     *
     * @return array<string, int>
     */
    protected function sumFields(array $fields, ?string $job): array
    {
        $totals = ['n' => 0, 'err' => 0, 'ms' => 0, 'skip' => 0];

        foreach ($fields as $field => $value) {
            $separatorPosition = strrpos($field, '|');
            if ($separatorPosition === false) {
                continue;
            }
            $fieldJob = substr($field, 0, $separatorPosition);
            $metric = substr($field, $separatorPosition + 1);
            if (($job !== null && $fieldJob !== $job) || !isset($totals[$metric])) {
                continue;
            }
            $totals[$metric] += $value;
        }

        return $totals;
    }

    /**
     * @return array<string> `YmdH` buckets in UTC, oldest first, the current hour last.
     */
    protected function getHourBuckets(int $now, int $count): array
    {
        $hours = [];
        for ($index = $count - 1; $index >= 0; $index--) {
            $hours[] = gmdate('YmdH', $now - $index * 3600);
        }

        return $hours;
    }

    /**
     * @param array<int> $sortedValues
     */
    protected function percentile(array $sortedValues, float $quantile): ?int
    {
        if ($sortedValues === []) {
            return null;
        }

        return $sortedValues[(int)max(0, ceil($quantile * count($sortedValues)) - 1)];
    }
}
