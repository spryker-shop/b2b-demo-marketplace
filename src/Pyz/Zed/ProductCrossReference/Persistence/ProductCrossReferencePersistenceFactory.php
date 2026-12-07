<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Persistence;

use Orm\Zed\ProductCrossReference\Persistence\PyzProductCrossReferenceQuery;
use Pyz\Zed\ProductCrossReference\Persistence\Propel\Mapper\ProductCrossReferenceMapper;
use Spryker\Zed\Kernel\Persistence\AbstractPersistenceFactory;

/**
 * @method \Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferenceRepositoryInterface getRepository()
 */
class ProductCrossReferencePersistenceFactory extends AbstractPersistenceFactory
{
    public function createProductCrossReferenceQuery(): PyzProductCrossReferenceQuery
    {
        return PyzProductCrossReferenceQuery::create();
    }

    public function createProductCrossReferenceMapper(): ProductCrossReferenceMapper
    {
        return new ProductCrossReferenceMapper();
    }
}
