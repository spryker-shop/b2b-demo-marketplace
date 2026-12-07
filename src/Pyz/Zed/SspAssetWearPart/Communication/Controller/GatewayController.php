<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Communication\Controller;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;

/**
 * @method \Pyz\Zed\SspAssetWearPart\Business\SspAssetWearPartFacadeInterface getFacade()
 * @method \Pyz\Zed\SspAssetWearPart\Persistence\SspAssetWearPartRepositoryInterface getRepository()
 */
class GatewayController extends AbstractGatewayController
{
    public function getSspAssetWearPartCollectionAction(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer {
        return $this->getFacade()->getSspAssetWearPartCollection($sspAssetWearPartCriteriaTransfer);
    }
}
