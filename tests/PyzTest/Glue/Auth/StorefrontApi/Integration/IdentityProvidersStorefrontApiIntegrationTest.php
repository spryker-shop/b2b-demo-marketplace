<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Auth\StorefrontApi\Integration;

use PyzTest\Glue\Auth\AuthApiIntegrationTester;
use PyzTest\Glue\Auth\Helper\IdentityProviderStorefrontApiHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group IdentityProvidersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class IdentityProvidersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_LINK_TEXT = 'linkText';

    protected const string ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected AuthApiIntegrationTester $tester;

    /**
     * The provider configuration also holds the approved redirect URIs, the scopes and the state prefix; the response must not.
     */
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenAStorefrontApiProviderWhenGetCollectionThenOnlyItsNameAndLinkTextAreListed(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/identity-providers');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER], $this->getResourceIds($response));
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            static::ATTRIBUTE_LINK_TEXT => IdentityProviderStorefrontApiHelper::LINK_TEXT,
        ]);
        $this->assertSame([static::ATTRIBUTE_NAME, static::ATTRIBUTE_LINK_TEXT], array_keys($this->getFirstResourceAttributes($response)));
    }

    public function testGivenAProviderOfTheBackendApiOnlyWhenGetCollectionThenItIsNotListed(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/identity-providers');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getResourceIds($response));
    }

    public function testGivenAProviderWithoutAKnpuClientWhenGetCollectionThenItIsNotListed(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub([], []);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/identity-providers');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getResourceIds($response));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers/{identityProvider}')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenAStorefrontApiProviderWhenGetItemThenOnlyItsNameAndLinkTextAreReturned(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->getIdentityProvider(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, $this->getResourceId($response));
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            static::ATTRIBUTE_LINK_TEXT => IdentityProviderStorefrontApiHelper::LINK_TEXT,
        ]);
        $this->assertSame([static::ATTRIBUTE_NAME, static::ATTRIBUTE_LINK_TEXT], array_keys($this->getResourceAttributes($response)));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('GET', '/identity-providers/{identityProvider}', Response::HTTP_NOT_FOUND, '006')]
    public function testGivenAProviderOfTheBackendApiWhenGetItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->getIdentityProvider(IdentityProviderStorefrontApiHelper::BACKEND_API_IDENTITY_PROVIDER);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_NOT_FOUND, '006', static::ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND);
    }

    public function testGivenAListedProviderWhenFollowingItsSelfLinkThenTheProviderIsReturned(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();
        $listResponse = $this->tester->handleApiRequest('GET', '/identity-providers');
        $selfLink = (string)($this->getJsonApiMembers($listResponse, static::JSON_API_KEY_DATA)[0][static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF] ?? '');

        // Act
        $response = $this->tester->handleApiRequest('GET', (string)parse_url($selfLink, PHP_URL_PATH));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, $this->getResourceId($response));
    }

    protected function getIdentityProvider(string $identityProvider): Response
    {
        return $this->tester->handleApiRequest('GET', sprintf('/identity-providers/%s', $identityProvider));
    }
}
