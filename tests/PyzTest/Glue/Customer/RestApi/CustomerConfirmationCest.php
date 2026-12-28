<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Customer\RestApi;

use Codeception\Util\HttpCode;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCustomerConfirmationAttributesTransfer;
use PyzTest\Glue\Customer\CustomerApiTester;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Customer
 * @group RestApi
 * @group CustomerConfirmationCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class CustomerConfirmationCest
{
    protected CustomerRestApiFixtures $fixtures;

    protected CustomerTransfer $customerTransfer;

    public function _before(CustomerApiTester $I): void
    {
        /** @var \PyzTest\Glue\Customer\RestApi\CustomerRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(CustomerRestApiFixtures::class);

        $this->fixtures = $fixtures;

        $this->customerTransfer = $I->haveCustomer(
            [
                CustomerTransfer::NEW_PASSWORD => 'change123',
                CustomerTransfer::PASSWORD => 'change123',
                CustomerTransfer::REGISTRATION_KEY => uniqid(),
            ],
        );
    }

    public function requestPostCustomerConfirmationActivatesCustomerProfile(CustomerApiTester $I): void
    {
        // Arrange
        $restCustomerConfirmationAttributesTransfer = (new RestCustomerConfirmationAttributesTransfer())
            ->setRegistrationKey($this->customerTransfer->getRegistrationKey());

        // Act
        $I->sendPost(
            $I->formatUrl(CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION,
                    'attributes' => $restCustomerConfirmationAttributesTransfer->modifiedToArray(true, true),
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
    }
}
