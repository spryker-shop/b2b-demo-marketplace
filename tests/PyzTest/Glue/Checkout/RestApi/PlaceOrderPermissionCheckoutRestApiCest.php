<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Checkout\RestApi;

use Codeception\Util\HttpCode;
use PyzTest\Glue\Checkout\CheckoutApiTester;
use PyzTest\Glue\Checkout\RestApi\Fixtures\PlaceOrderPermissionCheckoutRestApiFixtures;
use Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Checkout
 * @group RestApi
 * @group PlaceOrderPermissionCheckoutRestApiCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class PlaceOrderPermissionCheckoutRestApiCest
{
    protected const string QUOTE_REQUIRES_APPROVAL_ERROR_DETAIL = "You can't place this order because of your purchasing limit, please send your cart for approval or contact your manager.";

    protected PlaceOrderPermissionCheckoutRestApiFixtures $fixtures;

    public function loadFixtures(CheckoutApiTester $I): void
    {
        /** @var \PyzTest\Glue\Checkout\RestApi\Fixtures\PlaceOrderPermissionCheckoutRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(PlaceOrderPermissionCheckoutRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestCheckoutByCompanyUserWithoutPlaceOrderPermissionIsRejected(CheckoutApiTester $I): void
    {
        // Arrange
        $customerTransfer = $this->fixtures->getCustomerWithoutPlaceOrderPermissionTransfer();
        $I->authorizeCustomerToGlue($customerTransfer);
        $quoteTransfer = $I->havePersistentQuoteWithItemsAndItemLevelShipment(
            $customerTransfer,
            [$I->getQuoteItemOverrideData($I->haveProductWithMerchantOfferAndStock(), $this->fixtures->getShipmentMethodTransfer(), 5)],
        );
        $quoteTransfer = $I->getCartFacade()->validateQuote($quoteTransfer)->getQuoteTransfer();

        // Act
        $I->sendPost($I->buildCheckoutUrl(), [
            'data' => [
                'type' => CheckoutRestApiConfig::RESOURCE_CHECKOUT,
                'attributes' => [
                    'idCart' => $quoteTransfer->getUuid(),
                    'billingAddress' => $I->getAddressRequestPayload($quoteTransfer->getBillingAddress()),
                    'payments' => $I->getPaymentRequestPayload(),
                    'shipments' => [$I->getSplitShipmentRequestPayload($quoteTransfer->getItems()->offsetGet(0))],
                ],
            ],
        ]);

        // Assert
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseErrorsHaveDetail(static::QUOTE_REQUIRES_APPROVAL_ERROR_DETAIL);
    }
}
