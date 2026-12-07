<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Business\Reader;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferenceRepositoryInterface;

class ProductCrossReferenceReader implements ProductCrossReferenceReaderInterface
{
    public function __construct(
        protected ProductCrossReferenceRepositoryInterface $productCrossReferenceRepository,
        protected ProductCrossReferenceServiceInterface $productCrossReferenceService,
    ) {
    }

    public function getProductCrossReferenceCollection(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer {
        $competitorSkusNormalized = [];

        foreach ($productCrossReferenceCriteriaTransfer->getCompetitorSkus() as $competitorSku) {
            $competitorSkuNormalized = $this->productCrossReferenceService->normalizeCompetitorSku($competitorSku);

            if ($competitorSkuNormalized === '') {
                continue;
            }

            $competitorSkusNormalized[$competitorSkuNormalized] = $competitorSkuNormalized;
        }

        return $this->productCrossReferenceRepository
            ->getProductCrossReferenceCollectionByNormalizedCompetitorSkus(array_values($competitorSkusNormalized));
    }
}
