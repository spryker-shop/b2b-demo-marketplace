<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Persistence;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;

interface ProductCrossReferenceRepositoryInterface
{
    /**
     * @param list<string> $competitorSkusNormalized
     */
    public function getProductCrossReferenceCollectionByNormalizedCompetitorSkus(
        array $competitorSkusNormalized,
    ): ProductCrossReferenceCollectionTransfer;
}
