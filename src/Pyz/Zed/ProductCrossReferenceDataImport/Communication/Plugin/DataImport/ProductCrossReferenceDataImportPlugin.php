<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Communication\Plugin\DataImport;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Pyz\Zed\ProductCrossReferenceDataImport\ProductCrossReferenceDataImportConfig;
use Spryker\Zed\DataImport\Dependency\Plugin\DataImportPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \Pyz\Zed\ProductCrossReferenceDataImport\Business\ProductCrossReferenceDataImportFacadeInterface getFacade()
 * @method \Pyz\Zed\ProductCrossReferenceDataImport\ProductCrossReferenceDataImportConfig getConfig()
 */
class ProductCrossReferenceDataImportPlugin extends AbstractPlugin implements DataImportPluginInterface
{
    /**
     * {@inheritDoc}
     * - Imports cross-references of other vendor part numbers to own concrete SKUs.
     *
     * @api
     */
    public function import(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null): DataImporterReportTransfer
    {
        return $this->getFacade()->importProductCrossReference($dataImporterConfigurationTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getImportType(): string
    {
        return ProductCrossReferenceDataImportConfig::IMPORT_TYPE_PRODUCT_CROSS_REFERENCE;
    }
}
