<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Business;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;

interface ProductCrossReferenceFacadeInterface
{
    /**
     * Specification:
     * - Normalizes each part number in `ProductCrossReferenceCriteria.competitorSkus` (no separators, upper case).
     * - Finds the cross-references whose normalized part number matches one of the normalized input part numbers.
     * - Returns all matches of all brands, sorted by brand.
     * - Returns an empty collection when no part number is given.
     *
     * @api
     */
    public function getProductCrossReferenceCollection(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer;
}
