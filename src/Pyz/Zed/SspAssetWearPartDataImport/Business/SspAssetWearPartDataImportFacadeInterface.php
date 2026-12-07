<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPartDataImport\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;

interface SspAssetWearPartDataImportFacadeInterface
{
    /**
     * Specification:
     * - Imports the wear parts of SSP assets (asset reference, SKU, quantity, date of the last replacement).
     * - Updates an existing row with the same asset reference and SKU.
     *
     * @api
     */
    public function importSspAssetWearParts(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterReportTransfer;
}
