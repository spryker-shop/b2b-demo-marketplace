<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\CustomerAccess\RestApi;

use Codeception\Example;
use Codeception\Util\HttpCode;
use PyzTest\Glue\CustomerAccess\CustomerAccessApiTester;
use PyzTest\Glue\CustomerAccess\RestApi\Fixtures\ProductPricesCustomerAccessRestApiFixtures;
use Spryker\Glue\ProductPricesRestApi\ProductPricesRestApiConfig;

/**
 * The project hides prices from customers who are not logged in.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group CustomerAccess
 * @group RestApi
 * @group ProductPricesCustomerAccessRestApiCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class ProductPricesCustomerAccessRestApiCest
{
    /**
     * @uses \Spryker\ApiPlatform\Security\AccessDeniedErrorResponseBuilder::ERROR_CODE_MISSING_ACCESS_TOKEN
     */
    protected const string ERROR_CODE_MISSING_ACCESS_TOKEN = '002';

    protected ProductPricesCustomerAccessRestApiFixtures $fixtures;

    public function loadFixtures(CustomerAccessApiTester $I): void
    {
        /** @var \PyzTest\Glue\CustomerAccess\RestApi\Fixtures\ProductPricesCustomerAccessRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(ProductPricesCustomerAccessRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     *
     * @dataProvider productPricesResourceDataProvider
     */
    public function requestProductPricesByAnonymousCustomerIsForbidden(CustomerAccessApiTester $I, Example $example): void
    {
        // Act
        $I->sendGet($this->buildProductPricesUrl($I, $example['url']));

        // Assert
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->seeResponseErrorsHaveCode(static::ERROR_CODE_MISSING_ACCESS_TOKEN);
    }

    /**
     * @depends loadFixtures
     *
     * @dataProvider productPricesResourceDataProvider
     */
    public function requestProductPricesByLoggedInCustomerReturnsPrices(CustomerAccessApiTester $I, Example $example): void
    {
        // Arrange
        $I->authorizeCustomerToGlue($this->fixtures->getCustomerTransfer());

        // Act
        $I->sendGet($this->buildProductPricesUrl($I, $example['url']));

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseDataContainsResourceCollectionOfTypeWithSizeOf($example['resource'], 1);
    }

    /**
     * @return array<array<string, string>>
     */
    protected function productPricesResourceDataProvider(): array
    {
        return [
            [
                'resource' => ProductPricesRestApiConfig::RESOURCE_ABSTRACT_PRODUCT_PRICES,
                'url' => 'abstract-products/{abstractSku}/abstract-product-prices',
            ],
            [
                'resource' => ProductPricesRestApiConfig::RESOURCE_CONCRETE_PRODUCT_PRICES,
                'url' => 'concrete-products/{concreteSku}/concrete-product-prices',
            ],
        ];
    }

    protected function buildProductPricesUrl(CustomerAccessApiTester $I, string $url): string
    {
        $productConcreteTransfer = $this->fixtures->getProductConcreteTransfer();

        return $I->formatUrl($url, [
            'abstractSku' => $productConcreteTransfer->getAbstractSkuOrFail(),
            'concreteSku' => $productConcreteTransfer->getSkuOrFail(),
        ]);
    }
}
