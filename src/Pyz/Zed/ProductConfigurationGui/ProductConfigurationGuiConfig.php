<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductConfigurationGui;

use Spryker\Zed\ProductConfigurationGui\ProductConfigurationGuiConfig as SprykerProductConfigurationGuiConfig;

class ProductConfigurationGuiConfig extends SprykerProductConfigurationGuiConfig
{
    protected const string FILE_EXTENSION_JSON = 'json';

    /**
     * @var list<string>
     */
    protected const array MIME_TYPES_JSON = ['application/json', 'text/plain'];

    /**
     * @uses \SprykerShop\Shared\DateTimeConfiguratorPageExample\DateTimeConfiguratorPageExampleConfig::CONFIGURABLE_PRODUCT_CONFIGURATOR_KEY
     */
    protected const string CONFIGURATOR_KEY_CONFIGURABLE_PRODUCT = 'CONFIGURABLE_PRODUCT';

    /**
     * @uses \SprykerShop\Shared\DateTimeConfiguratorPageExample\DateTimeConfiguratorPageExampleConfig::DATE_TIME_CONFIGURATOR_KEY
     */
    protected const string CONFIGURATOR_KEY_DATE_TIME = 'DATE_TIME_CONFIGURATOR';

    protected const string TRANSLATION_KEY_INTRO = 'date_time_configurator_page_example.configurator_setup.intro';

    /**
     * @var list<string>
     */
    protected const array TRANSLATION_KEYS_STEPS = [
        'date_time_configurator_page_example.configurator_setup.step.download',
        'date_time_configurator_page_example.configurator_setup.step.edit',
        'date_time_configurator_page_example.configurator_setup.step.upload',
    ];

    protected const string TRANSLATION_KEY_NOTE = 'date_time_configurator_page_example.configurator_setup.note';

    /**
     * @return array<string, list<string>>
     */
    public function getConfigurationFileMimeTypesByExtension(): array
    {
        return [
            static::FILE_EXTENSION_JSON => static::MIME_TYPES_JSON,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getConfigurationFileExtensionsByConfiguratorKey(): array
    {
        return [
            static::CONFIGURATOR_KEY_CONFIGURABLE_PRODUCT => static::FILE_EXTENSION_JSON,
            static::CONFIGURATOR_KEY_DATE_TIME => static::FILE_EXTENSION_JSON,
        ];
    }
}
