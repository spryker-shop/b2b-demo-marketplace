<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Business;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Pyz\Zed\ProductCrossReference\Business\ProductCrossReferenceBusinessFactory getFactory()
 * @method \Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferenceRepositoryInterface getRepository()
 */
class ProductCrossReferenceFacade extends AbstractFacade implements ProductCrossReferenceFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getProductCrossReferenceCollection(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer {
        return $this->getFactory()
            ->createProductCrossReferenceReader()
            ->getProductCrossReferenceCollection($productCrossReferenceCriteriaTransfer);
    }
}
