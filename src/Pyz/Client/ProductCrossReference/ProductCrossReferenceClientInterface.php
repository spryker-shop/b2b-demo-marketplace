<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ProductCrossReference;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;

interface ProductCrossReferenceClientInterface
{
    /**
     * Specification:
     * - Makes a Zed request.
     * - Finds the cross-references for the part numbers of other vendors in `ProductCrossReferenceCriteria.competitorSkus`.
     * - Compares part numbers without separators and case (e.g. "vp-b50.nbr" matches "VP B50 NBR").
     * - Returns all matches, sorted by the brand of the other vendor.
     *
     * @api
     */
    public function getProductCrossReferenceCollection(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer;
}
