<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Business;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Pyz\Zed\SspAssetWearPart\Persistence\SspAssetWearPartRepositoryInterface getRepository()
 */
class SspAssetWearPartFacade extends AbstractFacade implements SspAssetWearPartFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer
     *
     * @return \Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer
     */
    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer {
        return $this->getRepository()->getSspAssetWearPartCollection($sspAssetWearPartCriteriaTransfer);
    }
}
