<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPartDataImport\Business\DataImportStep;

use Orm\Zed\SspAssetWearPart\Persistence\PyzSspAssetWearPartQuery;
use Pyz\Zed\SspAssetWearPartDataImport\Business\DataSet\SspAssetWearPartDataSetInterface;
use Spryker\Zed\DataImport\Business\Exception\InvalidDataException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;

class SspAssetWearPartWriterStep implements DataImportStepInterface
{
    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\InvalidDataException
     */
    public function execute(DataSetInterface $dataSet): void
    {
        $assetReference = (string)$dataSet[SspAssetWearPartDataSetInterface::COLUMN_ASSET_REFERENCE];
        $sku = (string)$dataSet[SspAssetWearPartDataSetInterface::COLUMN_SKU];

        if ($assetReference === '' || $sku === '') {
            throw new InvalidDataException('The columns "asset_reference" and "sku" must not be empty.');
        }

        $sspAssetWearPartEntity = PyzSspAssetWearPartQuery::create()
            ->filterByAssetReference($assetReference)
            ->filterBySku($sku)
            ->findOneOrCreate();

        $sspAssetWearPartEntity
            ->setQuantity(max(1, (int)$dataSet[SspAssetWearPartDataSetInterface::COLUMN_QUANTITY]))
            ->setLastReplacedAt($dataSet[SspAssetWearPartDataSetInterface::COLUMN_LAST_REPLACED_AT])
            ->save();
    }
}
