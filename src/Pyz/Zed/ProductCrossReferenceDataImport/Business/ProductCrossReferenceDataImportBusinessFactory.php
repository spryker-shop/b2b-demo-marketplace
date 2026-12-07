<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Pyz\Zed\ProductCrossReferenceDataImport\Business\Step\ProductCrossReferenceWriterStep;
use Pyz\Zed\ProductCrossReferenceDataImport\ProductCrossReferenceDataImportDependencyProvider;
use Spryker\Zed\DataImport\Business\DataImportBusinessFactory;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;

/**
 * @method \Pyz\Zed\ProductCrossReferenceDataImport\ProductCrossReferenceDataImportConfig getConfig()
 */
class ProductCrossReferenceDataImportBusinessFactory extends DataImportBusinessFactory
{
    public function createProductCrossReferenceDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterInterface {
        $dataImporter = $this->getCsvDataImporterFromConfig(
            $dataImporterConfigurationTransfer ?? $this->getConfig()->getProductCrossReferenceDataImporterConfiguration(),
        );

        $dataSetStepBroker = $this->createTransactionAwareDataSetStepBroker();
        $dataSetStepBroker->addStep($this->createProductCrossReferenceWriterStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);

        return $dataImporter;
    }

    public function createProductCrossReferenceWriterStep(): DataImportStepInterface
    {
        return new ProductCrossReferenceWriterStep(
            $this->getProductCrossReferenceService(),
            $this->getConfig()->getMatchLevels(),
        );
    }

    public function getProductCrossReferenceService(): ProductCrossReferenceServiceInterface
    {
        return $this->getProvidedDependency(ProductCrossReferenceDataImportDependencyProvider::SERVICE_PRODUCT_CROSS_REFERENCE);
    }
}
