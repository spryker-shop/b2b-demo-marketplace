<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Persistence;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;

interface SspAssetWearPartRepositoryInterface
{
    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer;
}
