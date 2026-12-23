<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductConfigurationGui;

use Spryker\Zed\ProductConfigurationGui\ProductConfigurationGuiDependencyProvider as SprykerProductConfigurationGuiDependencyProvider;
use SprykerShop\Zed\DateTimeConfiguratorPageExample\Communication\Plugin\ProductConfigurationGui\ConfigurableProductConfigurationSummaryRenderStrategyPlugin;

class ProductConfigurationGuiDependencyProvider extends SprykerProductConfigurationGuiDependencyProvider
{
    /**
     * @return list<\Spryker\Zed\ProductConfigurationGui\Dependency\Plugin\ProductConfigurationSummaryRenderStrategyPluginInterface>
     */
    protected function getProductConfigurationSummaryRenderStrategyPlugins(): array
    {
        return [
            new ConfigurableProductConfigurationSummaryRenderStrategyPlugin(),
        ];
    }
}
