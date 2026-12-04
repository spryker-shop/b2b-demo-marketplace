<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductConfigurationShoppingListWidget;

use SprykerShop\Yves\ProductConfigurationShoppingListWidget\ProductConfigurationShoppingListWidgetConfig as SprykerProductConfigurationShoppingListWidgetConfig;

class ProductConfigurationShoppingListWidgetConfig extends SprykerProductConfigurationShoppingListWidgetConfig
{
    /**
     * @var string
     *
     * @uses \Pyz\Shared\WaterTreatmentConfiguratorPageExample\WaterTreatmentConfiguratorPageExampleConfig::WATER_TREATMENT_CONFIGURATOR_KEY
     */
    protected const WATER_TREATMENT_CONFIGURATOR_KEY = 'WATER_TREATMENT_CONFIGURATOR';

    /**
     * @uses \SprykerShop\Shared\DateTimeConfiguratorPageExample\DateTimeConfiguratorPageExampleConfig::CONFIGURABLE_PRODUCT_CONFIGURATOR_KEY
     */
    protected const string CONFIGURATOR_KEY_CONFIGURABLE_PRODUCT = 'CONFIGURABLE_PRODUCT';

    /**
     * @api
     *
     * @return array<string>
     */
    public function getSupportedConfiguratorKeys(): array
    {
        return [
            static::WATER_TREATMENT_CONFIGURATOR_KEY,
            static::CONFIGURATOR_KEY_CONFIGURABLE_PRODUCT,
        ];
    }
}
