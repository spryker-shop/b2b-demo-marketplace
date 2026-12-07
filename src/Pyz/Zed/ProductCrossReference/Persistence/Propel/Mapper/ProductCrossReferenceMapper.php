<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceTransfer;
use Orm\Zed\ProductCrossReference\Persistence\PyzProductCrossReference;
use Propel\Runtime\Collection\Collection;

class ProductCrossReferenceMapper
{
    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\ProductCrossReference\Persistence\PyzProductCrossReference> $productCrossReferenceEntities
     */
    public function mapProductCrossReferenceEntitiesToProductCrossReferenceCollectionTransfer(
        Collection $productCrossReferenceEntities,
        ProductCrossReferenceCollectionTransfer $productCrossReferenceCollectionTransfer,
    ): ProductCrossReferenceCollectionTransfer {
        foreach ($productCrossReferenceEntities as $productCrossReferenceEntity) {
            $productCrossReferenceCollectionTransfer->addProductCrossReference(
                $this->mapProductCrossReferenceEntityToProductCrossReferenceTransfer(
                    $productCrossReferenceEntity,
                    new ProductCrossReferenceTransfer(),
                ),
            );
        }

        return $productCrossReferenceCollectionTransfer;
    }

    public function mapProductCrossReferenceEntityToProductCrossReferenceTransfer(
        PyzProductCrossReference $productCrossReferenceEntity,
        ProductCrossReferenceTransfer $productCrossReferenceTransfer,
    ): ProductCrossReferenceTransfer {
        return $productCrossReferenceTransfer
            ->setIdProductCrossReference($productCrossReferenceEntity->getIdProductCrossReference())
            ->setCompetitorBrand($productCrossReferenceEntity->getCompetitorBrand())
            ->setCompetitorSku($productCrossReferenceEntity->getCompetitorSku())
            ->setCompetitorSkuNormalized($productCrossReferenceEntity->getCompetitorSkuNormalized())
            ->setSku($productCrossReferenceEntity->getSku())
            ->setMatchLevel($productCrossReferenceEntity->getMatchLevel())
            ->setNote($productCrossReferenceEntity->getNote());
    }
}
