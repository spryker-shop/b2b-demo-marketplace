<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing\Controller;

use Generated\Shared\Transfer\ItemTransfer;
use Pyz\Yves\GripperSizing\Plugin\Router\GripperSizingRouteProviderPlugin;
use Spryker\Yves\Kernel\PermissionAwareTrait;
use Spryker\Yves\Kernel\View\View;
use SprykerShop\Shared\CartPage\Plugin\AddCartItemPermissionPlugin;
use SprykerShop\Yves\ShopApplication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * @method \Pyz\Yves\GripperSizing\GripperSizingConfig getConfig()
 * @method \Pyz\Yves\GripperSizing\GripperSizingFactory getFactory()
 */
class GripperSizingController extends AbstractController
{
    use PermissionAwareTrait;

    public const string CSRF_TOKEN_ID_CALCULATE = 'gripper-sizing-calculate';

    public const string CSRF_TOKEN_ID_ADD_TO_CART = 'gripper-sizing-add-to-cart';

    private const string REQUEST_PARAMETER_TOKEN = '_token';

    private const string REQUEST_PARAMETER_ITEMS = 'items';

    private const string ITEM_KEY_SKU = 'sku';

    private const string ITEM_KEY_QUANTITY = 'quantity';

    /**
     * @uses \SprykerShop\Yves\CartPage\Plugin\Router\CartPageRouteProviderPlugin::ROUTE_NAME_CART
     */
    private const string ROUTE_NAME_CART = 'cart';

    private const string GLOSSARY_KEY_CSRF_ERROR = 'form.csrf.error.text';

    private const string GLOSSARY_KEY_PERMISSION_FAILED = 'global.permission.failed';

    private const string GLOSSARY_KEY_NOTHING_TO_ADD = 'gripper_sizing.message.nothing_to_add';

    private const string GLOSSARY_KEY_ADDED_TO_CART = 'gripper_sizing.message.added_to_cart';

    private const string DEFAULT_LANGUAGE = 'en';

    public function indexAction(Request $request): View|RedirectResponse
    {
        $gripperSizingRequestReader = $this->getFactory()->createGripperSizingRequestReader();
        $gripperSizingRequestTransfer = $gripperSizingRequestReader->getDefaultRequest();
        $gripperSizingResultTransfer = null;

        if ($request->isMethod(Request::METHOD_POST)) {
            if (!$this->isCsrfTokenValid(static::CSRF_TOKEN_ID_CALCULATE, $request)) {
                $this->addErrorMessage(self::GLOSSARY_KEY_CSRF_ERROR);

                return $this->redirectResponseInternal(GripperSizingRouteProviderPlugin::ROUTE_NAME_GRIPPER_SIZING);
            }

            $gripperSizingRequestTransfer = $gripperSizingRequestReader->readFromRequest($request);
            $gripperSizingResultTransfer = $this->getFactory()
                ->createGripperSetBuilder()
                ->build($gripperSizingRequestTransfer, $this->getLocale());
        }

        return $this->view(
            [
                'sizingRequest' => $gripperSizingRequestTransfer,
                'sizingResult' => $gripperSizingResultTransfer,
                'numbersOfCups' => $this->getFactory()->getConfig()->getAllowedNumbersOfCups(),
                'loadCases' => $this->getFactory()->getConfig()->getAllowedLoadCases(),
                'surfaces' => $this->getFactory()->getConfig()->getAllowedSurfaces(),
                'areaGripperUrl' => $this->getAreaGripperUrl(),
                'calculateTokenId' => static::CSRF_TOKEN_ID_CALCULATE,
                'addToCartTokenId' => static::CSRF_TOKEN_ID_ADD_TO_CART,
            ],
            [],
            '@GripperSizing/views/gripper-sizing/gripper-sizing.twig',
        );
    }

    public function addToCartAction(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid(static::CSRF_TOKEN_ID_ADD_TO_CART, $request)) {
            $this->addErrorMessage(self::GLOSSARY_KEY_CSRF_ERROR);

            return $this->redirectResponseInternal(GripperSizingRouteProviderPlugin::ROUTE_NAME_GRIPPER_SIZING);
        }

        if (!$this->canAddCartItem()) {
            $this->addErrorMessage(self::GLOSSARY_KEY_PERMISSION_FAILED);

            return $this->redirectResponseInternal(GripperSizingRouteProviderPlugin::ROUTE_NAME_GRIPPER_SIZING);
        }

        $itemTransfers = $this->getAllowedItemTransfers($request);

        if ($itemTransfers === []) {
            $this->addErrorMessage(self::GLOSSARY_KEY_NOTHING_TO_ADD);

            return $this->redirectResponseInternal(GripperSizingRouteProviderPlugin::ROUTE_NAME_GRIPPER_SIZING);
        }

        $itemTransfers = $this->executePreAddToCartPlugins($itemTransfers, $request->request->all());

        $this->getFactory()->getCartClient()->addItems($itemTransfers, $request->request->all());
        $this->addSuccessMessage(self::GLOSSARY_KEY_ADDED_TO_CART);

        return $this->redirectResponseInternal(self::ROUTE_NAME_CART);
    }

    /**
     * Accepts only the SKUs that the sizing assistant can recommend, so the form cannot add other products.
     *
     * @return list<\Generated\Shared\Transfer\ItemTransfer>
     */
    private function getAllowedItemTransfers(Request $request): array
    {
        $config = $this->getFactory()->getConfig();
        $allowedSkus = $config->getAllowedCartSkus();
        $itemTransfers = [];

        foreach ($request->request->all(self::REQUEST_PARAMETER_ITEMS) as $item) {
            if (!is_array($item) || !in_array($item[self::ITEM_KEY_SKU] ?? null, $allowedSkus, true)) {
                continue;
            }

            $itemTransfers[] = (new ItemTransfer())
                ->setSku((string)$item[self::ITEM_KEY_SKU])
                ->setQuantity(min(max((int)($item[self::ITEM_KEY_QUANTITY] ?? 1), 1), $config->getMaxCartQuantity()));
        }

        return $itemTransfers;
    }

    private function getAreaGripperUrl(): string
    {
        $areaGripperUrls = $this->getFactory()->getConfig()->getAreaGripperCategoryUrls();
        $language = substr((string)$this->getLocale(), 0, 2);

        return $areaGripperUrls[$language] ?? $areaGripperUrls[self::DEFAULT_LANGUAGE];
    }

    private function isCsrfTokenValid(string $tokenId, Request $request): bool
    {
        $token = (string)$request->request->get(self::REQUEST_PARAMETER_TOKEN, '');

        return $this->getFactory()
            ->getCsrfTokenManager()
            ->isTokenValid(new CsrfToken($tokenId, $token));
    }

    private function canAddCartItem(): bool
    {
        $customerTransfer = $this->getFactory()->getCartClient()->getQuote()->getCustomer();

        if ($customerTransfer === null || $customerTransfer->getCompanyUserTransfer() === null) {
            return true;
        }

        return $this->can(AddCartItemPermissionPlugin::KEY);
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
