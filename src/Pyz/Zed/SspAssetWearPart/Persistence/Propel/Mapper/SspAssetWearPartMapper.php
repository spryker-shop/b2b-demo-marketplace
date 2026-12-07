<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\SspAssetWearPartCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartTransfer;
use Orm\Zed\SspAssetWearPart\Persistence\PyzSspAssetWearPart;
use Propel\Runtime\Collection\Collection;

class SspAssetWearPartMapper
{
    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\SspAssetWearPart\Persistence\PyzSspAssetWearPart> $sspAssetWearPartEntities
     */
    public function mapEntitiesToSspAssetWearPartCollectionTransfer(
        Collection $sspAssetWearPartEntities,
        SspAssetWearPartCollectionTransfer $sspAssetWearPartCollectionTransfer,
    ): SspAssetWearPartCollectionTransfer {
        foreach ($sspAssetWearPartEntities as $sspAssetWearPartEntity) {
            $sspAssetWearPartCollectionTransfer->addSspAssetWearPart(
                $this->mapEntityToSspAssetWearPartTransfer($sspAssetWearPartEntity, new SspAssetWearPartTransfer()),
            );
        }

        return $sspAssetWearPartCollectionTransfer;
    }

    public function mapEntityToSspAssetWearPartTransfer(
        PyzSspAssetWearPart $sspAssetWearPartEntity,
        SspAssetWearPartTransfer $sspAssetWearPartTransfer,
    ): SspAssetWearPartTransfer {
        return $sspAssetWearPartTransfer
            ->setIdSspAssetWearPart($sspAssetWearPartEntity->getIdSspAssetWearPart())
            ->setAssetReference($sspAssetWearPartEntity->getAssetReference())
            ->setSku($sspAssetWearPartEntity->getSku())
            ->setQuantity($sspAssetWearPartEntity->getQuantity())
            ->setLastReplacedAt($sspAssetWearPartEntity->getLastReplacedAt('Y-m-d'));
    }
}
