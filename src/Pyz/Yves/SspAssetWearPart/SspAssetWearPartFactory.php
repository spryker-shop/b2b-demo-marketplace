<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart;

use Pyz\Client\SspAssetWearPart\SspAssetWearPartClientInterface;
use Pyz\Yves\SspAssetWearPart\Calculator\WearPartDueCalculator;
use Pyz\Yves\SspAssetWearPart\Calculator\WearPartDueCalculatorInterface;
use Pyz\Yves\SspAssetWearPart\Date\CurrentDateProvider;
use Pyz\Yves\SspAssetWearPart\Date\CurrentDateProviderInterface;
use Pyz\Yves\SspAssetWearPart\Form\SspAssetWearPartReorderForm;
use Pyz\Yves\SspAssetWearPart\Reader\WearPartStatusReader;
use Pyz\Yves\SspAssetWearPart\Reader\WearPartStatusReaderInterface;
use Spryker\Client\Cart\CartClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

/**
 * @method \Pyz\Yves\SspAssetWearPart\SspAssetWearPartConfig getConfig()
 */
class SspAssetWearPartFactory extends AbstractFactory
{
    public function createWearPartStatusReader(): WearPartStatusReaderInterface
    {
        return new WearPartStatusReader(
            $this->getSspAssetWearPartClient(),
            $this->getProductStorageClient(),
            $this->getPriceProductStorageClient(),
            $this->getLocaleClient(),
            $this->createWearPartDueCalculator(),
            $this->createCurrentDateProvider(),
            $this->getConfig(),
        );
    }

    public function createWearPartDueCalculator(): WearPartDueCalculatorInterface
    {
        return new WearPartDueCalculator($this->getConfig()->getDueSoonThresholdDays());
    }

    public function createCurrentDateProvider(): CurrentDateProviderInterface
    {
        return new CurrentDateProvider();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function getSspAssetWearPartReorderForm(array $data = []): FormInterface
    {
        return $this->getFormFactory()->create(SspAssetWearPartReorderForm::class, $data);
    }

    public function getFormFactory(): FormFactoryInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::FORM_FACTORY);
    }

    public function getSspAssetWearPartClient(): SspAssetWearPartClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_SSP_ASSET_WEAR_PART);
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function getPriceProductStorageClient(): PriceProductStorageClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_PRICE_PRODUCT_STORAGE);
    }

    public function getCartClient(): CartClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_CART);
    }

    public function getLocaleClient(): LocaleClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_LOCALE);
    }

    /**
     * @return array<\SprykerShop\Yves\CartPageExtension\Dependency\Plugin\PreAddToCartPluginInterface>
     */
    public function getPreAddToCartPlugins(): array
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::PLUGINS_PRE_ADD_TO_CART);
    }
}
