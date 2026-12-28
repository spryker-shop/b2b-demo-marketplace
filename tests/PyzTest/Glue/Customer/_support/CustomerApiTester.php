<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Customer;

use Generated\Shared\Transfer\RestCustomersAttributesTransfer;
use Pyz\Zed\Customer\CustomerConfig;
use SprykerTest\Glue\Testify\Tester\ApiEndToEndTester;

/**
 * Inherited Methods
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause()
 *
 * @SuppressWarnings(\PyzTest\Glue\Customer\PHPMD)
 */
class CustomerApiTester extends ApiEndToEndTester
{
    use _generated\CustomerApiTesterActions;

    public static function getTooLongPassword(): string
    {
        return str_pad('Change!23456', (new CustomerConfig())->getCustomerPasswordMaxLength() + 1, 'pqwertyuio');
    }

    public static function getPasswordTooLongMessage(string $field): string
    {
        return sprintf(
            '%s => This value is too long. It should have %d characters or less.',
            $field,
            (new CustomerConfig())->getCustomerPasswordMaxLength(),
        );
    }

    public static function getPasswordTooShortMessage(string $field): string
    {
        return sprintf(
            '%s => This value is too short. It should have %d characters or more.',
            $field,
            (new CustomerConfig())->getCustomerPasswordMinLength(),
        );
    }

    public function assertRegisteredCustomersAttributes(
        RestCustomersAttributesTransfer $expectedRestCustomersAttributesTransfer,
        array $restCustomersAttributesTransferData,
    ): void {
        $restCustomersAttributesTransfer = (new RestCustomersAttributesTransfer())
            ->fromArray($restCustomersAttributesTransferData, true);

        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getEmail(),
            $restCustomersAttributesTransfer->getEmail(),
        );
        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getFirstName(),
            $restCustomersAttributesTransfer->getFirstName(),
        );
        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getLastName(),
            $restCustomersAttributesTransfer->getLastName(),
        );
        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getDateOfBirth(),
            $restCustomersAttributesTransfer->getDateOfBirth(),
        );
        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getGender(),
            $restCustomersAttributesTransfer->getGender(),
        );
        $this->assertSame(
            $expectedRestCustomersAttributesTransfer->getSalutation(),
            $restCustomersAttributesTransfer->getSalutation(),
        );
    }
}
