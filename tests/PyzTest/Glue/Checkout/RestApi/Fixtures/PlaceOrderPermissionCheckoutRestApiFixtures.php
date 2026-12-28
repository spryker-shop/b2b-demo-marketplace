<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Checkout\RestApi\Fixtures;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleCollectionTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PermissionCollectionTransfer;
use Generated\Shared\Transfer\ShipmentMethodTransfer;
use PyzTest\Glue\Checkout\CheckoutApiTester;
use Spryker\Zed\Company\CompanyDependencyProvider;
use SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelper;
use SprykerTest\Shared\Testify\Fixtures\FixturesBuilderInterface;
use SprykerTest\Shared\Testify\Fixtures\FixturesContainerInterface;

class PlaceOrderPermissionCheckoutRestApiFixtures implements FixturesBuilderInterface, FixturesContainerInterface
{
    protected const string TEST_USERNAME = 'PlaceOrderPermissionCheckoutRestApiFixtures';

    protected const string TEST_PASSWORD = 'change123';

    protected CustomerTransfer $customerWithoutPlaceOrderPermissionTransfer;

    protected ShipmentMethodTransfer $shipmentMethodTransfer;

    public function getCustomerWithoutPlaceOrderPermissionTransfer(): CustomerTransfer
    {
        return $this->customerWithoutPlaceOrderPermissionTransfer;
    }

    public function getShipmentMethodTransfer(): ShipmentMethodTransfer
    {
        return $this->shipmentMethodTransfer;
    }

    public function buildFixtures(CheckoutApiTester $I): FixturesContainerInterface
    {
        $I->truncateSalesOrderThresholds();

        $this->customerWithoutPlaceOrderPermissionTransfer = $I->confirmCustomer($I->haveCustomer([
            CustomerTransfer::USERNAME => static::TEST_USERNAME,
            CustomerTransfer::PASSWORD => static::TEST_PASSWORD,
            CustomerTransfer::NEW_PASSWORD => static::TEST_PASSWORD,
        ]));
        $this->haveCompanyUserWithoutPermissions($I, $this->customerWithoutPlaceOrderPermissionTransfer);
        $this->shipmentMethodTransfer = $this->haveStandardShipmentMethod($I);

        return $this;
    }

    protected function haveCompanyUserWithoutPermissions(CheckoutApiTester $I, CustomerTransfer $customerTransfer): void
    {
        $I->setDependency(CompanyDependencyProvider::COMPANY_POST_SAVE_PLUGINS, []);

        $companyTransfer = $I->haveActiveCompany([CompanyTransfer::STATUS => 'approved']);
        $companyBusinessUnitTransfer = $I->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $companyTransfer->getIdCompany(),
        ]);
        $companyRoleTransfer = $I->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $companyTransfer->getIdCompany(),
            CompanyRoleTransfer::PERMISSION_COLLECTION => new PermissionCollectionTransfer(),
        ]);
        $companyUserTransfer = $I->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompany(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnit(),
            CompanyUserTransfer::COMPANY_ROLE_COLLECTION => (new CompanyRoleCollectionTransfer())->addRole($companyRoleTransfer),
        ]);

        $I->assignCompanyRolesToCompanyUser($companyUserTransfer);
    }

    protected function haveStandardShipmentMethod(CheckoutApiTester $I): ShipmentMethodTransfer
    {
        return $I->haveShipmentMethod(
            [
                ShipmentMethodTransfer::CARRIER_NAME => 'Spryker Dummy Shipment',
                ShipmentMethodTransfer::NAME => 'Standard',
            ],
            [],
            ShipmentMethodDataHelper::DEFAULT_PRICE_LIST,
            [$I->getStoreFacade()->getCurrentStore()->getIdStore()],
        );
    }
}
