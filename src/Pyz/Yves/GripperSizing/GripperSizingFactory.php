<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing;

use Pyz\Service\GripperSizing\GripperSizingServiceInterface;
use Pyz\Yves\GripperSizing\Builder\GripperSetBuilder;
use Pyz\Yves\GripperSizing\Reader\GripperSizingRequestReader;
use Spryker\Client\Cart\CartClientInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @method \Pyz\Yves\GripperSizing\GripperSizingConfig getConfig()
 */
class GripperSizingFactory extends AbstractFactory
{
    public function createGripperSizingRequestReader(): GripperSizingRequestReader
    {
        return new GripperSizingRequestReader($this->getConfig());
    }

    public function createGripperSetBuilder(): GripperSetBuilder
    {
        return new GripperSetBuilder(
            $this->getConfig(),
            $this->getGripperSizingService(),
            $this->getProductStorageClient(),
            $this->getPriceProductStorageClient(),
        );
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function getPriceProductStorageClient(): PriceProductStorageClientInterface
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::CLIENT_PRICE_PRODUCT_STORAGE);
    }

    public function getCartClient(): CartClientInterface
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::CLIENT_CART);
    }

    public function getGripperSizingService(): GripperSizingServiceInterface
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::SERVICE_GRIPPER_SIZING);
    }

    public function getCsrfTokenManager(): CsrfTokenManagerInterface
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::SERVICE_FORM_CSRF_PROVIDER);
    }

    /**
     * @return array<\SprykerShop\Yves\CartPageExtension\Dependency\Plugin\PreAddToCartPluginInterface>
     */
    public function getPreAddToCartPlugins(): array
    {
        return $this->getProvidedDependency(GripperSizingDependencyProvider::PLUGINS_PRE_ADD_TO_CART);
    }
}
