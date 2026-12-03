<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats;

interface SchedulerStatsClientInterface
{
    /**
     * Specification:
     * - Stores a started scheduler execution and marks it as running.
     * - Never throws.
     *
     * @param array<string, scalar|null> $execution
     */
    public function saveStartedExecution(array $execution): void;

    /**
     * Specification:
     * - Stores a finished scheduler execution, adds it to the job history and the hourly counters.
     * - Never throws.
     *
     * @param array<string, scalar|null> $execution
     */
    public function saveFinishedExecution(array $execution): void;

    /**
     * Specification:
     * - Counts a run that was skipped because the previous run of the job still holds the lock.
     */
    public function countSkippedExecution(string $job): void;

    /**
     * Specification:
     * - Returns the data for the Back Office stats page: per-job summary for the window, running
     *   executions, hourly and daily totals, recent executions.
     *
     * @return array<string, mixed>
     */
    public function getOverview(int $windowSeconds, ?string $job, int $recentLimit): array;

    /**
     * @return array<string, string>|null
     */
    public function findExecution(string $id): ?array;
}
