<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SchedulerStats\Communication;

use Pyz\Client\SchedulerStats\SchedulerStatsClientInterface;
use Pyz\Zed\SchedulerStats\SchedulerStatsDependencyProvider;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;

class SchedulerStatsCommunicationFactory extends AbstractCommunicationFactory
{
    public function getSchedulerStatsClient(): SchedulerStatsClientInterface
    {
        return $this->getProvidedDependency(SchedulerStatsDependencyProvider::CLIENT_SCHEDULER_STATS);
    }
}
