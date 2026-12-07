<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Controller;

use Pyz\Yves\SspAssetWearPart\Form\SspAssetWearPartReorderForm;
use SprykerShop\Yves\ShopApplication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method \Pyz\Yves\SspAssetWearPart\SspAssetWearPartFactory getFactory()
 */
class ReorderController extends AbstractController
{
    /**
     * @uses \SprykerShop\Yves\CartPage\Plugin\Router\CartPageRouteProviderPlugin::ROUTE_NAME_CART
     *
     * @var string
     */
    protected const ROUTE_NAME_CART = 'cart';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_REORDER_SUCCESS = 'ssp_asset_wear_part.reorder.success';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_REORDER_NOTHING_DUE = 'ssp_asset_wear_part.reorder.nothing_due';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_REORDER_INVALID = 'ssp_asset_wear_part.reorder.invalid';

    public function indexAction(Request $request): RedirectResponse
    {
        $reorderForm = $this->getFactory()->getSspAssetWearPartReorderForm()->handleRequest($request);

        if (!$reorderForm->isSubmitted() || !$reorderForm->isValid()) {
            $this->addErrorMessage(static::GLOSSARY_KEY_REORDER_INVALID);

            return $this->redirectResponseInternal(static::ROUTE_NAME_CART);
        }

        $assetReference = (string)$reorderForm->get(SspAssetWearPartReorderForm::FIELD_ASSET_REFERENCE)->getData();
        $itemTransfers = $this->getFactory()->createWearPartStatusReader()->getDueItems($assetReference);

        if (!$itemTransfers) {
            $this->addInfoMessage(static::GLOSSARY_KEY_REORDER_NOTHING_DUE);

            return $this->redirectResponseInternal(static::ROUTE_NAME_CART);
        }

        $itemTransfers = $this->executePreAddToCartPlugins($itemTransfers, []);

        $this->getFactory()->getCartClient()->addItems($itemTransfers);
        $this->addSuccessMessage(static::GLOSSARY_KEY_REORDER_SUCCESS);

        return $this->redirectResponseInternal(static::ROUTE_NAME_CART);
    }

    /**
     * @param array<\Generated\Shared\Transfer\ItemTransfer> $itemTransfers
     * @param array<mixed> $params
     *
     * @return array<\Generated\Shared\Transfer\ItemTransfer>
     */
    private function executePreAddToCartPlugins(array $itemTransfers, array $params): array
    {
        $preAddToCartPlugins = $this->getFactory()->getPreAddToCartPlugins();

        foreach (array_keys($itemTransfers) as $index) {
            foreach ($preAddToCartPlugins as $preAddToCartPlugin) {
                $itemTransfers[$index] = $preAddToCartPlugin->preAddToCart($itemTransfers[$index], $params);
            }
        }

        return $itemTransfers;
    }
}
