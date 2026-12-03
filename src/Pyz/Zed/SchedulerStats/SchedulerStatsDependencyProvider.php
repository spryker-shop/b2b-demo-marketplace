<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SchedulerStats;

use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;

class SchedulerStatsDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string CLIENT_SCHEDULER_STATS = 'CLIENT_SCHEDULER_STATS';

    public function provideCommunicationLayerDependencies(Container $container): Container
    {
        $container = parent::provideCommunicationLayerDependencies($container);

        $container->set(static::CLIENT_SCHEDULER_STATS, function (Container $container) {
            return $container->getLocator()->schedulerStats()->client();
        });

        return $container;
    }
}
