<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport;

use Spryker\Zed\DataImport\DataImportDependencyProvider;
use Spryker\Zed\Kernel\Container;

class ProductCrossReferenceDataImportDependencyProvider extends DataImportDependencyProvider
{
    /**
     * @var string
     */
    public const SERVICE_PRODUCT_CROSS_REFERENCE = 'SERVICE_PRODUCT_CROSS_REFERENCE';

    public function provideBusinessLayerDependencies(Container $container): Container
    {
        $container = parent::provideBusinessLayerDependencies($container);
        $container = $this->addProductCrossReferenceService($container);

        return $container;
    }

    protected function addProductCrossReferenceService(Container $container): Container
    {
        $container->set(static::SERVICE_PRODUCT_CROSS_REFERENCE, function (Container $container) {
            return $container->getLocator()->productCrossReference()->service();
        });

        return $container;
    }
}
