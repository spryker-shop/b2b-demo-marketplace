<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats;

use Spryker\Client\Kernel\AbstractBundleConfig;

class SchedulerStatsConfig extends AbstractBundleConfig
{
    /**
     * Executions with their output tail are kept for 7 days.
     */
    public function getExecutionTtlSeconds(): int
    {
        return 7 * 86400;
    }

    /**
     * Hourly counters and per-job history are kept for 15 days.
     */
    public function getCounterTtlSeconds(): int
    {
        return 15 * 86400;
    }

    /**
     * 3,000 covers 2 days of an every-minute job, so the 24 h percentiles are exact.
     */
    public function getMaxExecutionsPerJob(): int
    {
        return 3000;
    }

    public function getMaxExecutionsTotal(): int
    {
        return 20000;
    }

    /**
     * The output is cut to its first and last part when it is longer than this.
     */
    public function getMaxOutputBytes(): int
    {
        return 32768;
    }

    public function getConnectionTimeoutSeconds(): float
    {
        return 0.5;
    }

    /**
     * A running entry older than this is from a killed worker and is dropped.
     * The vendor command handler stops any job after 300 s, so 420 s leaves a margin.
     */
    public function getStaleRunningSeconds(): int
    {
        return 420;
    }
}
