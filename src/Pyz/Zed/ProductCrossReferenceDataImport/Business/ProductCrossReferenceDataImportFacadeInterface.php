<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;

interface ProductCrossReferenceDataImportFacadeInterface
{
    /**
     * Specification:
     * - Imports cross-references (other vendor part number to own concrete SKU) from a CSV file.
     * - Requires the columns `competitor_brand`, `competitor_sku`, `sku`, `match_level`; `note` is optional.
     * - Accepts only the match levels `exact`, `equivalent`, `alternative`.
     * - Creates or updates the row per brand and part number, and stores the normalized part number.
     *
     * @api
     */
    public function importProductCrossReference(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterReportTransfer;
}
