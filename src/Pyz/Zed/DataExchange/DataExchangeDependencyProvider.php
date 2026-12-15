<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\DataExchange;

use Spryker\Zed\DataExchange\DataExchangeDependencyProvider as SprykerDataExchangeDependencyProvider;
use Spryker\Zed\Glossary\Communication\Plugin\DataExchange\GlossaryCsvSchemaPlugin;
use SprykerFeature\Zed\CustomerExperienceManagement\Communication\Plugin\DataExchange\CompanyBusinessUnitCsvSchemaPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\CategoryCsvSchemaPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\ProductCsvSchemaPlugin;
use SprykerFeature\Zed\ProductExperienceManagement\Communication\Plugin\DataExchange\SimpleProductCsvSchemaPlugin;

class DataExchangeDependencyProvider extends SprykerDataExchangeDependencyProvider
{
    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface>
     */
    protected function getImportSchemaPlugins(): array
    {
        return [
            new ProductCsvSchemaPlugin(),
            new SimpleProductCsvSchemaPlugin(),
            new GlossaryCsvSchemaPlugin(),
            new CategoryCsvSchemaPlugin(),
            new CompanyBusinessUnitCsvSchemaPlugin(),
        ];
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportSchemaPluginInterface>
     */
    protected function getExportSchemaPlugins(): array
    {
        return [
            new ProductCsvSchemaPlugin(),
            new SimpleProductCsvSchemaPlugin(),
            new GlossaryCsvSchemaPlugin(),
            new CategoryCsvSchemaPlugin(),
            new CompanyBusinessUnitCsvSchemaPlugin(),
        ];
    }
}
