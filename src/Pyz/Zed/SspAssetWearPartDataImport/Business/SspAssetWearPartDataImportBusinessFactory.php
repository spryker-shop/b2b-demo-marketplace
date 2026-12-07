<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPartDataImport\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Pyz\Zed\SspAssetWearPartDataImport\Business\DataImportStep\SspAssetWearPartWriterStep;
use Spryker\Zed\DataImport\Business\DataImportBusinessFactory;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;

/**
 * @method \Pyz\Zed\SspAssetWearPartDataImport\SspAssetWearPartDataImportConfig getConfig()
 */
class SspAssetWearPartDataImportBusinessFactory extends DataImportBusinessFactory
{
    public function createSspAssetWearPartDataImporter(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterInterface {
        $dataImporter = $this->getCsvDataImporterFromConfig(
            $dataImporterConfigurationTransfer ?: $this->getConfig()->getSspAssetWearPartDataImporterConfiguration(),
        );

        $dataSetStepBroker = $this->createTransactionAwareDataSetStepBroker();
        $dataSetStepBroker->addStep($this->createSspAssetWearPartWriterStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);

        return $dataImporter;
    }

    public function createSspAssetWearPartWriterStep(): DataImportStepInterface
    {
        return new SspAssetWearPartWriterStep();
    }
}
