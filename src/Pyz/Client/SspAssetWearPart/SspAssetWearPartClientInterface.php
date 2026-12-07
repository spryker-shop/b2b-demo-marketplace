<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SspAssetWearPart;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;

interface SspAssetWearPartClientInterface
{
    /**
     * Specification:
     * - Makes a Zed request.
     * - Returns the wear parts of the given SSP asset references (SKU, quantity, date of the last replacement).
     *
     * @api
     */
    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer;
}
