<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPart\Persistence;

use Orm\Zed\SspAssetWearPart\Persistence\PyzSspAssetWearPartQuery;
use Pyz\Zed\SspAssetWearPart\Persistence\Propel\Mapper\SspAssetWearPartMapper;
use Spryker\Zed\Kernel\Persistence\AbstractPersistenceFactory;

/**
 * @method \Pyz\Zed\SspAssetWearPart\Persistence\SspAssetWearPartRepositoryInterface getRepository()
 */
class SspAssetWearPartPersistenceFactory extends AbstractPersistenceFactory
{
    public function createSspAssetWearPartQuery(): PyzSspAssetWearPartQuery
    {
        return PyzSspAssetWearPartQuery::create();
    }

    public function createSspAssetWearPartMapper(): SspAssetWearPartMapper
    {
        return new SspAssetWearPartMapper();
    }
}
