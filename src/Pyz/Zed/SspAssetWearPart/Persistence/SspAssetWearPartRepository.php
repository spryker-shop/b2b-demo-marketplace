<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Persistence;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \Pyz\Zed\SspAssetWearPart\Persistence\SspAssetWearPartPersistenceFactory getFactory()
 */
class SspAssetWearPartRepository extends AbstractRepository implements SspAssetWearPartRepositoryInterface
{
    public function getSspAssetWearPartCollection(
        SspAssetWearPartCriteriaTransfer $sspAssetWearPartCriteriaTransfer,
    ): SspAssetWearPartCollectionTransfer {
        $sspAssetWearPartCollectionTransfer = new SspAssetWearPartCollectionTransfer();

        if (!$sspAssetWearPartCriteriaTransfer->getAssetReferences()) {
            return $sspAssetWearPartCollectionTransfer;
        }

        $sspAssetWearPartEntities = $this->getFactory()
            ->createSspAssetWearPartQuery()
            ->filterByAssetReference_In($sspAssetWearPartCriteriaTransfer->getAssetReferences())
            ->orderByAssetReference()
            ->orderByIdSspAssetWearPart()
            ->find();

        return $this->getFactory()
            ->createSspAssetWearPartMapper()
            ->mapEntitiesToSspAssetWearPartCollectionTransfer($sspAssetWearPartEntities, $sspAssetWearPartCollectionTransfer);
    }
}
