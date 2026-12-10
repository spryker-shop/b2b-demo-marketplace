<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\WaterTreatmentConfiguratorPageExample;

use SprykerShop\Configurator\DateTimeConfiguratorPageExample\ConfiguratorPage as SprykerShopConfiguratorPage;

class ConfiguratorPage extends SprykerShopConfiguratorPage
{
    protected function createConfiguratorRedirectUrl(): string
    {
        return sprintf(
            '%s://%s?token=%s',
            getenv('SPRYKER_WATER_TREATMENT_CONFIGURATOR_PORT') === '443' ? 'https' : 'http',
            getenv('SPRYKER_WATER_TREATMENT_CONFIGURATOR_HOST') ?: '',
            htmlspecialchars($this->session->getId()),
        );
    }
}
