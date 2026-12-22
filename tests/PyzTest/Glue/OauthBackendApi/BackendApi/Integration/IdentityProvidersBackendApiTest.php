<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\BackendApi\Integration;

use PyzTest\Glue\OauthBackendApi\Helper\IdentityProviderBackendApiHelper;
use PyzTest\Glue\OauthBackendApi\OauthBackendApiBackendApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\BackendApiTestCase;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group Integration
 * @group IdentityProvidersBackendApiTest
 * Add your own group annotations below this line
 */
class IdentityProvidersBackendApiTest extends BackendApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COLLECTION = '/identity-providers';

    protected const string URI_ITEM = '/identity-providers/%s';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_LINK_TEXT = 'linkText';

    protected const string UNKNOWN_IDENTITY_PROVIDER = 'sso_backend_api_unknown';

    protected const string ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected OauthBackendApiBackendApiIntegrationTester $tester;

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenABackendApiProviderWhenGetCollectionThenOnlyItsNameAndLinkTextAreListed(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([IdentityProviderBackendApiHelper::IDENTITY_PROVIDER], $this->getResourceIds($response));
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_LINK_TEXT => IdentityProviderBackendApiHelper::LINK_TEXT]);
        $this->assertSame(
            [static::ATTRIBUTE_NAME, static::ATTRIBUTE_LINK_TEXT],
            array_keys($this->getFirstResourceAttributes($response)),
        );
    }

    public function testGivenAProviderOfTheStorefrontApiOnlyWhenGetCollectionThenItIsNotListed(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveGlobalStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([IdentityProviderBackendApiHelper::IDENTITY_PROVIDER], $this->getResourceIds($response));
    }

    public function testGivenAKnpuClientInBothApiGroupsWhenGetCollectionThenItIsNotListed(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveGlobalStorefrontApiIdentityProvider(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER);
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getResourceIds($response));
    }

    public function testGivenAProviderWithoutAKnpuClientInTheGlueBackendWhenGetCollectionThenItIsNotListed(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub([], []);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getResourceIds($response));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers/{identityProvider}')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenAnEnabledProviderWhenGetItemThenItsNameAndLinkTextAreReturned(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ITEM, IdentityProviderBackendApiHelper::IDENTITY_PROVIDER));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_LINK_TEXT => IdentityProviderBackendApiHelper::LINK_TEXT]);
        $this->assertSame(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, $this->getResourceId($response));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers/{identityProvider}', Response::HTTP_NOT_FOUND, '006')]
    public function testGivenAnUnknownProviderWhenGetItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ITEM, static::UNKNOWN_IDENTITY_PROVIDER));

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_NOT_FOUND, '006', static::ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND);
    }

    public function testGivenAProviderOfTheStorefrontApiWhenGetItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveGlobalStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ITEM, IdentityProviderBackendApiHelper::STOREFRONT_API_IDENTITY_PROVIDER));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, '006');
    }
}
