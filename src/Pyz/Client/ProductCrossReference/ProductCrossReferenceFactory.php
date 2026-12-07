<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ProductCrossReference;

use Pyz\Client\ProductCrossReference\Zed\ProductCrossReferenceStub;
use Pyz\Client\ProductCrossReference\Zed\ProductCrossReferenceStubInterface;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class ProductCrossReferenceFactory extends AbstractFactory
{
    public function createProductCrossReferenceStub(): ProductCrossReferenceStubInterface
    {
        return new ProductCrossReferenceStub($this->getZedRequestClient());
    }

    public function getZedRequestClient(): ZedRequestClientInterface
    {
        return $this->getProvidedDependency(ProductCrossReferenceDependencyProvider::CLIENT_ZED_REQUEST);
    }
}
