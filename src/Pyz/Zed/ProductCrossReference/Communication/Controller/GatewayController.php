<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Communication\Controller;

use Generated\Shared\Transfer\ProductCrossReferenceCollectionTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;

/**
 * @method \Pyz\Zed\ProductCrossReference\Business\ProductCrossReferenceFacadeInterface getFacade()
 * @method \Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferenceRepositoryInterface getRepository()
 */
class GatewayController extends AbstractGatewayController
{
    public function getProductCrossReferenceCollectionAction(
        ProductCrossReferenceCriteriaTransfer $productCrossReferenceCriteriaTransfer,
    ): ProductCrossReferenceCollectionTransfer {
        return $this->getFacade()->getProductCrossReferenceCollection($productCrossReferenceCriteriaTransfer);
    }
}
