<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Customer\RestApi;

use Codeception\Example;
use Codeception\Util\HttpCode;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCustomerRestorePasswordAttributesTransfer;
use Generated\Shared\Transfer\RestErrorMessageTransfer;
use PyzTest\Glue\Customer\CustomerApiTester;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Glue\RestRequestValidator\RestRequestValidatorConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Customer
 * @group RestApi
 * @group CustomerRestorePasswordCest
 * Add your own group annotations below this line
 * @group EndToEnd
 */
class CustomerRestorePasswordCest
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
                CustomerTransfer::RESTORE_PASSWORD_KEY => uniqid(),
            ],
        );
        $I->confirmCustomer($this->customerTransfer);
    }

    public function requestPatchCustomerRestorePasswordUpdatesCustomerPassword(CustomerApiTester $I): void
    {
        $restCustomerRestorePasswordAttributesTransfer = (new RestCustomerRestorePasswordAttributesTransfer())
            ->setPassword('qwertyuI1!23')
            ->setConfirmPassword('qwertyuI1!23')
            ->setRestorePasswordKey($this->customerTransfer->getRestorePasswordKey());

        $I->sendPatch(
            $I->formatUrl(
                '{resourceCustomerPasswordRestore}/1',
                [
                    'resourceCustomerPasswordRestore' => CustomersRestApiConfig::RESOURCE_CUSTOMER_RESTORE_PASSWORD,
                ],
            ),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_RESTORE_PASSWORD,
                    'id' => '1',
                    'attributes' => $restCustomerRestorePasswordAttributesTransfer->modifiedToArray(true, true),
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
    }

    /**
     * @dataProvider requestPatchCustomerPasswordFailsValidationDataProvider
     */
    public function requestPatchCustomerPasswordFailsValidation(CustomerApiTester $I, Example $example): void
    {
        // Arrange
        $attributes = array_merge(
            $example['attributes'],
            [
                RestCustomerRestorePasswordAttributesTransfer::RESTORE_PASSWORD_KEY => $this->customerTransfer->getRestorePasswordKey(),
            ],
        );

        // Act
        $I->sendPatch(
            $I->formatUrl(
                '{resourceCustomerPasswordRestore}/1',
                [
                    'resourceCustomerPasswordRestore' => CustomersRestApiConfig::RESOURCE_CUSTOMER_RESTORE_PASSWORD,
                ],
            ),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_RESTORE_PASSWORD,
                    'id' => '1',
                    'attributes' => $attributes,
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs($example[RestErrorMessageTransfer::STATUS]);
        $I->seeResponseIsJson();
        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema);

        foreach ($example['errors'] as $index => $error) {
            $I->seeResponseErrorsHaveCode($error[RestErrorMessageTransfer::CODE], (string)$index);
            $I->seeResponseErrorsHaveStatus($error[RestErrorMessageTransfer::STATUS], (string)$index);
            $I->seeResponseErrorsHaveDetail($error[RestErrorMessageTransfer::DETAIL], (string)$index);
        }
    }

    protected function requestPatchCustomerPasswordFailsValidationDataProvider(): array
    {
        return [
            [
                'attributes' => [
                    RestCustomerRestorePasswordAttributesTransfer::PASSWORD => CustomerApiTester::getTooLongPassword(),
                    RestCustomerRestorePasswordAttributesTransfer::CONFIRM_PASSWORD => CustomerApiTester::getTooLongPassword(),
                ],
                RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                'errors' => [
                    [
                        RestErrorMessageTransfer::CODE => RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
                        RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                        RestErrorMessageTransfer::DETAIL => CustomerApiTester::getPasswordTooLongMessage('password'),
                    ],
                    [
                        RestErrorMessageTransfer::CODE => RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
                        RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                        RestErrorMessageTransfer::DETAIL => CustomerApiTester::getPasswordTooLongMessage('confirmPassword'),
                    ],
                ],
            ],
            [
                'attributes' => [
                    RestCustomerRestorePasswordAttributesTransfer::PASSWORD => 'qwe',
                    RestCustomerRestorePasswordAttributesTransfer::CONFIRM_PASSWORD => 'qwe',
                ],
                RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                'errors' => [
                    [
                        RestErrorMessageTransfer::CODE => RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
                        RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                        RestErrorMessageTransfer::DETAIL => CustomerApiTester::getPasswordTooShortMessage('password'),
                    ],
                    [
                        RestErrorMessageTransfer::CODE => RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
                        RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                        RestErrorMessageTransfer::DETAIL => 'password => Your password must include at least one uppercase letter, one lowercase letter, one number, and one special character from the following list: !@#$%^&*()_-+=[]{}|;:<>.,/?\~. Non-Latin and other special characters are not allowed.',
                    ],
                    [
                        RestErrorMessageTransfer::CODE => RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
                        RestErrorMessageTransfer::STATUS => Response::HTTP_UNPROCESSABLE_ENTITY,
                        RestErrorMessageTransfer::DETAIL => CustomerApiTester::getPasswordTooShortMessage('confirmPassword'),
                    ],
                ],
            ],
        ];
    }
}
