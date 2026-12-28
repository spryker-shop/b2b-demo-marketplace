<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Carts\RestApi;

use Codeception\Example;
use Codeception\Util\HttpCode;
use PyzTest\Glue\Carts\CartsApiTester;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;

/**
 * The project excludes the guest cart resources from the Storefront API.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Carts
 * @group RestApi
 * @group GuestCartsDisabledRestApiCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class GuestCartsDisabledRestApiCest
{
    protected const string ANONYMOUS_CUSTOMER_UNIQUE_ID = 'guest-carts-disabled-customer';

    /**
     * @dataProvider guestCartResourceDataProvider
     */
    public function requestGetGuestCartResourceReturnsNotFound(CartsApiTester $I, Example $example): void
    {
        // Arrange
        $I->haveHttpHeader(CartsRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID, static::ANONYMOUS_CUSTOMER_UNIQUE_ID);

        // Act
        $I->sendGet($I->formatUrl($example['resource']));

        // Assert
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    /**
     * @dataProvider guestCartResourceDataProvider
     */
    public function requestPostGuestCartResourceReturnsNotFound(CartsApiTester $I, Example $example): void
    {
        // Arrange
        $I->haveHttpHeader(CartsRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID, static::ANONYMOUS_CUSTOMER_UNIQUE_ID);

        // Act
        $I->sendPost($I->formatUrl($example['resource']), [
            'data' => [
                'type' => $example['resource'],
                'attributes' => ['sku' => 'any-sku', 'quantity' => 1],
            ],
        ]);

        // Assert
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    /**
     * Proves that the API serves carts, so the 404 responses above come from the exclusion.
     */
    public function requestGetCartsWithoutAccessTokenIsForbidden(CartsApiTester $I): void
    {
        // Act
        $I->sendGet($I->formatUrl(CartsRestApiConfig::RESOURCE_CARTS));

        // Assert
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    /**
     * @return array<array<string, string>>
     */
    protected function guestCartResourceDataProvider(): array
    {
        return [
            ['resource' => CartsRestApiConfig::RESOURCE_GUEST_CARTS],
            ['resource' => CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS],
        ];
    }
}
