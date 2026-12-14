<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Checkout\RestApi;

use Codeception\Util\HttpCode;
use PyzTest\Glue\Checkout\CheckoutApiTester;
use PyzTest\Glue\Checkout\RestApi\Fixtures\CompanyUserOrderAmendmentCheckoutRestApiFixtures;
use Spryker\Glue\CartReorderRestApi\CartReorderRestApiConfig;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Checkout
 * @group RestApi
 * @group CompanyUserOrderAmendmentCheckoutRestApiCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class CompanyUserOrderAmendmentCheckoutRestApiCest
{
    protected CompanyUserOrderAmendmentCheckoutRestApiFixtures $fixtures;

    public function loadFixtures(CheckoutApiTester $I): void
    {
        /** @var \PyzTest\Glue\Checkout\RestApi\Fixtures\CompanyUserOrderAmendmentCheckoutRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(CompanyUserOrderAmendmentCheckoutRestApiFixtures::class);
        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestCheckoutAmendedOrder(CheckoutApiTester $I): void
    {
        // Arrange
        $I->authorizeCustomerToGlue($this->fixtures->getCustomerTransfer());
        $I->sendPOST($I->buildCheckoutUrl(), $this->buildPayloadForCheckout($I));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $existingOrderReference = $I->getDataFromResponseByJsonPath('$.data.attributes.orderReference');
        // Every order item needs the `amendable` flag before reorder accepts the order.
        $I->checkCondition();
        $I->checkTimeout();

        $I->authorizeCustomerToGlue($this->fixtures->getCustomerTransferWithEditOrderPermission());

        $I->sendPOST($I->buildCartReorderUrl(), [
            'data' => [
                'type' => CartReorderRestApiConfig::RESOURCE_CART_REORDER,
                'attributes' => [
                    'orderReference' => $existingOrderReference,
                    'isAmendment' => true,
                ],
            ],
        ]);

        // A 422 body carries no data.id, which would crash buildAddCartItemUrl() and mask the cause.
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $idCart = $I->getDataFromResponseByJsonPath('$.data.id');
        $I->sendPOST($I->buildAddCartItemUrl($idCart), [
            'data' => [
                'type' => CartsRestApiConfig::RESOURCE_CART_ITEMS,
                'attributes' => [
                    'sku' => $this->fixtures->getProductConcreteTransfers()[1]->getSku(),
                    'productOfferReference' => $this->fixtures->getProductConcreteTransfers()[1]->getOffers()->getIterator()->current()->getProductOfferReferenceOrFail(),
                    'quantity' => 1,
                ],
            ],
        ]);

        // Act
        $I->sendPOST($I->buildCheckoutUrl(), $this->buildPayloadForCheckout($I, $idCart));

        // Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseIsJson();
        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->assertCheckoutResponseResourceHasCorrectData();

        $orderReference = $I->getDataFromResponseByJsonPath('$.data.attributes.orderReference');
        $salesOrderAmendmentEntity = $I->findSalesOrderAmendmentEntity($existingOrderReference);

        $I->assertSame($existingOrderReference, $orderReference);
        $I->assertSame($existingOrderReference, $salesOrderAmendmentEntity->getOriginalOrderReference());
        $I->assertSame($existingOrderReference, $salesOrderAmendmentEntity->getAmendedOrderReference());
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function buildPayloadForCheckout(CheckoutApiTester $I, ?string $idCart = null): array
    {
        $customerTransfer = $this->fixtures->getCustomerTransfer();
        $shipmentMethodTransfer = $this->fixtures->getShipmentMethodTransfer();
        $quoteTransfer = $I->havePersistentQuoteWithItemsAndItemLevelShipment(
            $customerTransfer,
            [$I->getQuoteItemOverrideData($this->fixtures->getProductConcreteTransfers()[0], $shipmentMethodTransfer, 1)],
        );
        $shippingAddressTransfer = $quoteTransfer->getItems()[0]->getShipment()->getShippingAddress();

        return [
            'data' => [
                'type' => CheckoutRestApiConfig::RESOURCE_CHECKOUT,
                'attributes' => [
                    'idCart' => $idCart ?? $quoteTransfer->getUuid(),
                    'billingAddress' => $I->getAddressRequestPayload($quoteTransfer->getBillingAddress()),
                    'shippingAddress' => $I->getAddressRequestPayload($shippingAddressTransfer),
                    'customer' => $I->getCustomerRequestPayload($customerTransfer),
                    'payments' => $I->getPaymentRequestPayload(),
                    'shipment' => $I->getShipmentRequestPayload($shipmentMethodTransfer->getIdShipmentMethod()),
                ],
            ],
        ];
    }
}
