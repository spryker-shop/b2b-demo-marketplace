<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ProductCrossReference;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \Pyz\Client\ProductCrossReference\ProductCrossReferenceFactory getFactory()
 */
class ProductCrossReferenceClient extends AbstractClient implements ProductCrossReferenceClientInterface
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
            ->createProductCrossReferenceStub()
            ->getProductCrossReferenceCollection($productCrossReferenceCriteriaTransfer);
    }
}
