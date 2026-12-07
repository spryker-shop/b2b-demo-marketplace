<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPartDataImport;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Spryker\Zed\DataImport\DataImportConfig;

class SspAssetWearPartDataImportConfig extends DataImportConfig
{
    /**
     * @var string
     */
    public const IMPORT_TYPE_SSP_ASSET_WEAR_PART = 'ssp-asset-wear-part';

    public function getSspAssetWearPartDataImporterConfiguration(): DataImporterConfigurationTransfer
    {
        return $this->buildImporterConfiguration(
            APPLICATION_ROOT_DIR . '/data/import/schmalz/ssp_asset_wear_part.csv',
            static::IMPORT_TYPE_SSP_ASSET_WEAR_PART,
        );
    }
}
