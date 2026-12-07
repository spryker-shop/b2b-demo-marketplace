<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Persistence;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Orm\Zed\ProductCrossReference\Persistence\Map\PyzProductCrossReferenceTableMap;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferencePersistenceFactory getFactory()
 */
class ProductCrossReferenceRepository extends AbstractRepository implements ProductCrossReferenceRepositoryInterface
{
    /**
     * @param list<string> $competitorSkusNormalized
     */
    public function getProductCrossReferenceCollectionByNormalizedCompetitorSkus(
        array $competitorSkusNormalized,
    ): ProductCrossReferenceCollectionTransfer {
        $productCrossReferenceCollectionTransfer = new ProductCrossReferenceCollectionTransfer();

        if ($competitorSkusNormalized === []) {
            return $productCrossReferenceCollectionTransfer;
        }

        $productCrossReferenceEntities = $this->getFactory()
            ->createProductCrossReferenceQuery()
            ->filterByCompetitorSkuNormalized_In($competitorSkusNormalized)
            ->orderBy(PyzProductCrossReferenceTableMap::COL_COMPETITOR_BRAND, Criteria::ASC)
            ->find();

        return $this->getFactory()
            ->createProductCrossReferenceMapper()
            ->mapProductCrossReferenceEntitiesToProductCrossReferenceCollectionTransfer(
                $productCrossReferenceEntities,
                $productCrossReferenceCollectionTransfer,
            );
    }
}
