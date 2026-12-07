<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SspAssetWearPart;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \Pyz\Client\SspAssetWearPart\SspAssetWearPartFactory getFactory()
 */
class SspAssetWearPartClient extends AbstractClient implements SspAssetWearPartClientInterface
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
        return $this->getFactory()
            ->createSspAssetWearPartStub()
            ->getSspAssetWearPartCollection($sspAssetWearPartCriteriaTransfer);
    }
}
