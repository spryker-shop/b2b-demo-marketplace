<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductConfiguration;

use Spryker\Zed\ProductConfiguration\ProductConfigurationDependencyProvider as SprykerProductConfigurationDependencyProvider;
use SprykerShop\Zed\DateTimeConfiguratorPageExample\Communication\Plugin\ProductConfiguration\ConfigurableProductConfigurationConfiguratorKeyResolverPlugin;
use SprykerShop\Zed\DateTimeConfiguratorPageExample\Communication\Plugin\ProductConfiguration\ConfigurableProductConfigurationDefaultDisplayDataStrategyPlugin;
use SprykerShop\Zed\DateTimeConfiguratorPageExample\Communication\Plugin\ProductConfiguration\ConfigurableProductConfigurationTemplatePlugin;
use SprykerShop\Zed\DateTimeConfiguratorPageExample\Communication\Plugin\ProductConfiguration\ConfigurableProductConfigurationValidatorStrategyPlugin;

class ProductConfigurationDependencyProvider extends SprykerProductConfigurationDependencyProvider
{
    /**
     * @return list<\Spryker\Zed\ProductConfigurationExtension\Dependency\Plugin\ProductConfigurationValidatorStrategyPluginInterface>
     */
    protected function getProductConfigurationValidatorStrategyPlugins(): array
    {
        return [
            new ConfigurableProductConfigurationValidatorStrategyPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\ProductConfigurationExtension\Dependency\Plugin\ProductConfigurationDefaultDisplayDataStrategyPluginInterface>
     */
    protected function getProductConfigurationDefaultDisplayDataStrategyPlugins(): array
    {
        return [
            new ConfigurableProductConfigurationDefaultDisplayDataStrategyPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\ProductConfigurationExtension\Dependency\Plugin\ProductConfigurationTemplatePluginInterface>
     */
    protected function getProductConfigurationTemplatePlugins(): array
    {
        return [
            new ConfigurableProductConfigurationTemplatePlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\ProductConfigurationExtension\Dependency\Plugin\ProductConfigurationConfiguratorKeyResolverPluginInterface>
     */
    protected function getProductConfigurationConfiguratorKeyResolverPlugins(): array
    {
        return [
            new ConfigurableProductConfigurationConfiguratorKeyResolverPlugin(),
        ];
    }
}
