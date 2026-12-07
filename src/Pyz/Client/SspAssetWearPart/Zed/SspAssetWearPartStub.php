<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SspAssetWearPart\Zed;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class SspAssetWearPartStub implements SspAssetWearPartStubInterface
{
    public function __construct(protected ZedRequestClientInterface $zedRequestClient)
    {
    }

    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer {
        /** @var \Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer $sspAssetWearPartCollectionTransfer */
        $sspAssetWearPartCollectionTransfer = $this->zedRequestClient->call(
            '/ssp-asset-wear-part/gateway/get-ssp-asset-wear-part-collection',
            $sspAssetWearPartCriteriaTransfer,
        );

        return $sspAssetWearPartCollectionTransfer;
    }
}
