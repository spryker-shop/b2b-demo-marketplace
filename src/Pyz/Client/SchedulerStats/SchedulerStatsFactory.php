<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SchedulerStats;

use Pyz\Client\SchedulerStats\Reader\SchedulerStatsReader;
use Pyz\Client\SchedulerStats\Storage\SchedulerStatsStorage;
use Spryker\Client\Kernel\AbstractFactory;

/**
 * @method \Pyz\Client\SchedulerStats\SchedulerStatsConfig getConfig()
 */
class SchedulerStatsFactory extends AbstractFactory
{
    protected static ?SchedulerStatsStorage $storage = null;

    /**
     * One storage per process, so the Valkey connection is reused across executions.
     */
    public function getStorage(): SchedulerStatsStorage
    {
        return static::$storage ??= new SchedulerStatsStorage($this->getConfig());
    }

    public function createReader(): SchedulerStatsReader
    {
        return new SchedulerStatsReader($this->getStorage(), $this->getConfig());
    }
}
