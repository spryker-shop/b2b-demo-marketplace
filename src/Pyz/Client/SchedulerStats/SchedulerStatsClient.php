<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats;

use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \Pyz\Client\SchedulerStats\SchedulerStatsFactory getFactory()
 */
class SchedulerStatsClient extends AbstractClient implements SchedulerStatsClientInterface
{
    /**
     * @param array<string, scalar|null> $execution
     */
    public function saveStartedExecution(array $execution): void
    {
        $this->getFactory()->getStorage()->saveStarted($execution);
    }

    /**
     * @param array<string, scalar|null> $execution
     */
    public function saveFinishedExecution(array $execution): void
    {
        $this->getFactory()->getStorage()->saveFinished($execution);
    }

    public function countSkippedExecution(string $job): void
    {
        $this->getFactory()->getStorage()->countSkipped($job);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(int $windowSeconds, ?string $job, int $recentLimit): array
    {
        return $this->getFactory()->createReader()->getOverview($windowSeconds, $job, $recentLimit);
    }

    /**
     * @return array<string, string>|null
     */
    public function findExecution(string $id): ?array
    {
        return $this->getFactory()->getStorage()->getExecution($id);
    }
}
