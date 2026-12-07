<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReference\Business;

use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Pyz\Zed\ProductCrossReference\Business\Reader\ProductCrossReferenceReader;
use Pyz\Zed\ProductCrossReference\Business\Reader\ProductCrossReferenceReaderInterface;
use Pyz\Zed\ProductCrossReference\ProductCrossReferenceDependencyProvider;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;

/**
 * @method \Pyz\Zed\ProductCrossReference\Persistence\ProductCrossReferenceRepositoryInterface getRepository()
 */
class ProductCrossReferenceBusinessFactory extends AbstractBusinessFactory
{
    public function createProductCrossReferenceReader(): ProductCrossReferenceReaderInterface
    {
        return new ProductCrossReferenceReader(
            $this->getRepository(),
            $this->getProductCrossReferenceService(),
        );
    }

    public function getProductCrossReferenceService(): ProductCrossReferenceServiceInterface
    {
        return $this->getProvidedDependency(ProductCrossReferenceDependencyProvider::SERVICE_PRODUCT_CROSS_REFERENCE);
    }
}
