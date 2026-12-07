<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ProductCrossReference\Zed;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class ProductCrossReferenceStub implements ProductCrossReferenceStubInterface
{
    public function __construct(protected ZedRequestClientInterface $zedRequestClient)
    {
    }

    /**
     * @uses \Pyz\Zed\ProductCrossReference\Communication\Controller\GatewayController::getProductCrossReferenceCollectionAction()
     */
    public function getProductCrossReferenceCollection(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer {
        /** @var \Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer $productCrossReferenceCollectionTransfer */
        $productCrossReferenceCollectionTransfer = $this->zedRequestClient->call(
            '/product-cross-reference/gateway/get-product-cross-reference-collection',
            $productCrossReferenceCriteriaTransfer,
        );

        return $productCrossReferenceCollectionTransfer;
    }
}
