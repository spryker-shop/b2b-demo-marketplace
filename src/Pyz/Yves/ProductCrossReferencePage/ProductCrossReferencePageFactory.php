<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage;

use Pyz\Client\ProductCrossReference\ProductCrossReferenceClientInterface;
use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Pyz\Yves\ProductCrossReferencePage\Builder\CrossReferenceResultBuilder;
use Pyz\Yves\ProductCrossReferencePage\Builder\CrossReferenceResultBuilderInterface;
use Pyz\Yves\ProductCrossReferencePage\Parser\PartListParser;
use Pyz\Yves\ProductCrossReferencePage\Parser\PartListParserInterface;
use Spryker\Client\Cart\CartClientInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @method \Pyz\Yves\ProductCrossReferencePage\ProductCrossReferencePageConfig getConfig()
 */
class ProductCrossReferencePageFactory extends AbstractFactory
{
    public function createPartListParser(): PartListParserInterface
    {
        return new PartListParser($this->getConfig());
    }

    public function createCrossReferenceResultBuilder(): CrossReferenceResultBuilderInterface
    {
        return new CrossReferenceResultBuilder(
            $this->getProductCrossReferenceClient(),
            $this->getProductCrossReferenceService(),
            $this->getProductStorageClient(),
            $this->getPriceProductStorageClient(),
        );
    }

    public function getProductCrossReferenceClient(): ProductCrossReferenceClientInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::CLIENT_PRODUCT_CROSS_REFERENCE);
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function getPriceProductStorageClient(): PriceProductStorageClientInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::CLIENT_PRICE_PRODUCT_STORAGE);
    }

    public function getCartClient(): CartClientInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::CLIENT_CART);
    }

    public function getProductCrossReferenceService(): ProductCrossReferenceServiceInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::SERVICE_PRODUCT_CROSS_REFERENCE);
    }

    public function getCsrfTokenManager(): CsrfTokenManagerInterface
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::SERVICE_FORM_CSRF_PROVIDER);
    }

    /**
     * @return array<\SprykerShop\Yves\CartPageExtension\Dependency\Plugin\PreAddToCartPluginInterface>
     */
    public function getPreAddToCartPlugins(): array
    {
        return $this->getProvidedDependency(ProductCrossReferencePageDependencyProvider::PLUGINS_PRE_ADD_TO_CART);
    }
}
