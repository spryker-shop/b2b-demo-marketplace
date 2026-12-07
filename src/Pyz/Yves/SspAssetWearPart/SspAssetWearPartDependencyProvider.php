<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart;

use Spryker\Shared\Application\ApplicationConstants;
use Spryker\Yves\Kernel\AbstractBundleDependencyProvider;
use Spryker\Yves\Kernel\Container;
use SprykerShop\Yves\MerchantProductWidget\Plugin\CartPage\MerchantProductPreAddToCartPlugin;

class SspAssetWearPartDependencyProvider extends AbstractBundleDependencyProvider
{
    /**
     * @var string
     */
    public const CLIENT_SSP_ASSET_WEAR_PART = 'CLIENT_SSP_ASSET_WEAR_PART';

    /**
     * @var string
     */
    public const CLIENT_PRODUCT_STORAGE = 'CLIENT_PRODUCT_STORAGE';

    /**
     * @var string
     */
    public const CLIENT_PRICE_PRODUCT_STORAGE = 'CLIENT_PRICE_PRODUCT_STORAGE';

    /**
     * @var string
     */
    public const CLIENT_CART = 'CLIENT_CART';

    /**
     * @var string
     */
    public const CLIENT_LOCALE = 'CLIENT_LOCALE';

    /**
     * @var string
     */
    public const FORM_FACTORY = ApplicationConstants::FORM_FACTORY;

    public const string PLUGINS_PRE_ADD_TO_CART = 'PLUGINS_PRE_ADD_TO_CART';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addSspAssetWearPartClient($container);
        $container = $this->addProductStorageClient($container);
        $container = $this->addPriceProductStorageClient($container);
        $container = $this->addCartClient($container);
        $container = $this->addPreAddToCartPlugins($container);
        $container = $this->addLocaleClient($container);

        return $container;
    }

    protected function addSspAssetWearPartClient(Container $container): Container
    {
        $container->set(static::CLIENT_SSP_ASSET_WEAR_PART, function (Container $container) {
            return $container->getLocator()->sspAssetWearPart()->client();
        });

        return $container;
    }

    protected function addProductStorageClient(Container $container): Container
    {
        $container->set(static::CLIENT_PRODUCT_STORAGE, function (Container $container) {
            return $container->getLocator()->productStorage()->client();
        });

        return $container;
    }

    protected function addPriceProductStorageClient(Container $container): Container
    {
        $container->set(static::CLIENT_PRICE_PRODUCT_STORAGE, function (Container $container) {
            return $container->getLocator()->priceProductStorage()->client();
        });

        return $container;
    }

    protected function addCartClient(Container $container): Container
    {
        $container->set(static::CLIENT_CART, function (Container $container) {
            return $container->getLocator()->cart()->client();
        });

        return $container;
    }

    protected function addLocaleClient(Container $container): Container
    {
        $container->set(static::CLIENT_LOCALE, function (Container $container) {
            return $container->getLocator()->locale()->client();
        });

        return $container;
    }

    private function addPreAddToCartPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_PRE_ADD_TO_CART, function () {
            return $this->getPreAddToCartPlugins();
        });

        return $container;
    }

    /**
     * @return array<\SprykerShop\Yves\CartPageExtension\Dependency\Plugin\PreAddToCartPluginInterface>
     */
    protected function getPreAddToCartPlugins(): array
    {
        return [
            new MerchantProductPreAddToCartPlugin(),
        ];
    }
}
