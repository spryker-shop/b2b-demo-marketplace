<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Controller;

use Generated\Shared\Transfer\ItemTransfer;
use Pyz\Yves\ProductCrossReferencePage\Plugin\Router\ProductCrossReferencePageRouteProviderPlugin;
use Spryker\Yves\Kernel\PermissionAwareTrait;
use Spryker\Yves\Kernel\View\View;
use SprykerShop\Shared\CartPage\Plugin\AddCartItemPermissionPlugin;
use SprykerShop\Yves\ShopApplication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * @method \Pyz\Yves\ProductCrossReferencePage\ProductCrossReferencePageConfig getConfig()
 * @method \Pyz\Yves\ProductCrossReferencePage\ProductCrossReferencePageFactory getFactory()
 */
class CrossReferenceController extends AbstractController
{
    use PermissionAwareTrait;

    /**
     * @var string
     */
    public const CSRF_TOKEN_ID_SEARCH = 'cross-reference-search';

    /**
     * @var string
     */
    public const CSRF_TOKEN_ID_ADD_TO_CART = 'cross-reference-add-to-cart';

    /**
     * @var string
     */
    protected const REQUEST_PARAMETER_PART_LIST = 'partList';

    /**
     * @var string
     */
    protected const REQUEST_PARAMETER_ITEMS = 'items';

    /**
     * @var string
     */
    protected const REQUEST_PARAMETER_EXAMPLE = 'example';

    /**
     * @var string
     */
    protected const REQUEST_PARAMETER_TOKEN = '_token';

    /**
     * @var string
     */
    protected const ITEM_KEY_SKU = 'sku';

    /**
     * @var string
     */
    protected const ITEM_KEY_QUANTITY = 'quantity';

    /**
     * @var string
     */
    protected const ITEM_KEY_SELECTED = 'selected';

    /**
     * @uses \SprykerShop\Yves\CartPage\Plugin\Router\CartPageRouteProviderPlugin::ROUTE_NAME_CART
     *
     * @var string
     */
    protected const ROUTE_NAME_CART = 'cart';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_CSRF_ERROR = 'form.csrf.error.text';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_PERMISSION_FAILED = 'global.permission.failed';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_NOTHING_SELECTED = 'cross_reference_page.message.nothing_selected';

    /**
     * @var string
     */
    protected const GLOSSARY_KEY_ADDED_TO_CART = 'cross_reference_page.message.added_to_cart';

    public function indexAction(Request $request): View|RedirectResponse
    {
        $partList = $request->query->getBoolean(static::REQUEST_PARAMETER_EXAMPLE)
            ? $this->getFactory()->getConfig()->getExamplePartList()
            : '';
        $crossReferenceResultTransfer = null;

        if ($request->isMethod(Request::METHOD_POST)) {
            if (!$this->isCsrfTokenValid(static::CSRF_TOKEN_ID_SEARCH, $request)) {
                $this->addErrorMessage(static::GLOSSARY_KEY_CSRF_ERROR);

                return $this->redirectResponseInternal(ProductCrossReferencePageRouteProviderPlugin::ROUTE_NAME_CROSS_REFERENCE);
            }

            $partList = (string)$request->request->get(static::REQUEST_PARAMETER_PART_LIST, '');
            $crossReferencePartLineTransfers = $this->getFactory()->createPartListParser()->parse($partList);
            $crossReferenceResultTransfer = $this->getFactory()
                ->createCrossReferenceResultBuilder()
                ->build($crossReferencePartLineTransfers);
        }

        return $this->view(
            [
                'partList' => $partList,
                'crossReferenceResult' => $crossReferenceResultTransfer,
                'searchTokenId' => static::CSRF_TOKEN_ID_SEARCH,
                'addToCartTokenId' => static::CSRF_TOKEN_ID_ADD_TO_CART,
            ],
            [],
            '@ProductCrossReferencePage/views/cross-reference/cross-reference.twig',
        );
    }

    public function addToCartAction(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid(static::CSRF_TOKEN_ID_ADD_TO_CART, $request)) {
            $this->addErrorMessage(static::GLOSSARY_KEY_CSRF_ERROR);

            return $this->redirectResponseInternal(ProductCrossReferencePageRouteProviderPlugin::ROUTE_NAME_CROSS_REFERENCE);
        }

        if (!$this->canAddCartItem()) {
            $this->addErrorMessage(static::GLOSSARY_KEY_PERMISSION_FAILED);

            return $this->redirectResponseInternal(ProductCrossReferencePageRouteProviderPlugin::ROUTE_NAME_CROSS_REFERENCE);
        }

        $itemTransfers = $this->getSelectedItemTransfers($request);

        if ($itemTransfers === []) {
            $this->addErrorMessage(static::GLOSSARY_KEY_NOTHING_SELECTED);

            return $this->redirectResponseInternal(ProductCrossReferencePageRouteProviderPlugin::ROUTE_NAME_CROSS_REFERENCE);
        }

        $itemTransfers = $this->executePreAddToCartPlugins($itemTransfers, $request->request->all());

        $this->getFactory()->getCartClient()->addItems($itemTransfers, $request->request->all());
        $this->addSuccessMessage(static::GLOSSARY_KEY_ADDED_TO_CART);

        return $this->redirectResponseInternal(static::ROUTE_NAME_CART);
    }

    /**
     * @return list<\Generated\Shared\Transfer\ItemTransfer>
     */
    protected function getSelectedItemTransfers(Request $request): array
    {
        $itemTransfers = [];
        $maxQuantity = $this->getFactory()->getConfig()->getMaxQuantity();

        foreach ($request->request->all(static::REQUEST_PARAMETER_ITEMS) as $item) {
            if (!is_array($item) || empty($item[static::ITEM_KEY_SELECTED]) || empty($item[static::ITEM_KEY_SKU])) {
                continue;
            }

            $quantity = min(max((int)($item[static::ITEM_KEY_QUANTITY] ?? 1), 1), $maxQuantity);

            $itemTransfers[] = (new ItemTransfer())
                ->setSku((string)$item[static::ITEM_KEY_SKU])
                ->setQuantity($quantity);
        }

        return $itemTransfers;
    }

    protected function isCsrfTokenValid(string $tokenId, Request $request): bool
    {
        $token = (string)$request->request->get(static::REQUEST_PARAMETER_TOKEN, '');

        return $this->getFactory()
            ->getCsrfTokenManager()
            ->isTokenValid(new CsrfToken($tokenId, $token));
    }

    protected function canAddCartItem(): bool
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
