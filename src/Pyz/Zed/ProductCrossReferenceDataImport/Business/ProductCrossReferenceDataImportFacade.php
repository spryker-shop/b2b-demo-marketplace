<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Pyz\Zed\ProductCrossReferenceDataImport\Business\ProductCrossReferenceDataImportBusinessFactory getFactory()
 */
class ProductCrossReferenceDataImportFacade extends AbstractFacade implements ProductCrossReferenceDataImportFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function importProductCrossReference(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterReportTransfer {
        return $this->getFactory()
            ->createProductCrossReferenceDataImporter($dataImporterConfigurationTransfer)
            ->import($dataImporterConfigurationTransfer);
    }
}
