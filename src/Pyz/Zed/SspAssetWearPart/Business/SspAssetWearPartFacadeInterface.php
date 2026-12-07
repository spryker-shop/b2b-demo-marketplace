<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Business;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;

interface SspAssetWearPartFacadeInterface
{
    /**
     * Specification:
     * - Returns the wear parts that are registered for the given SSP asset references.
     * - Each wear part has the SKU, the quantity per asset and the date of the last replacement.
     * - Returns an empty collection when no asset reference is given.
     *
     * @api
     */
    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer;
}
