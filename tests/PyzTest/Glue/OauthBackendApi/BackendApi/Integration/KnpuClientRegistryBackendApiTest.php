<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\BackendApi\Integration;

use Codeception\Stub;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\KnpUOAuth2ClientBundle;
use League\OAuth2\Client\Provider\GenericProvider;
use PyzTest\Glue\OauthBackendApi\Helper\IdentityProviderBackendApiHelper;
use PyzTest\Glue\OauthBackendApi\OauthBackendApiBackendApiIntegrationTester;
use Spryker\Zed\SecurityOauthKnpu\Business\SecurityOauthKnpuBusinessFactory;
use SprykerTest\ApiPlatform\Test\BackendApiTestCase;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group Integration
 * @group KnpuClientRegistryBackendApiTest
 * Add your own group annotations below this line
 */
class KnpuClientRegistryBackendApiTest extends BackendApiTestCase
{
    protected const string STUB_CLIENT_NAME = 'sso_backend_api_stub';

    protected const array GENERIC_KNPU_CLIENT_CONFIGURATION = [
        'type' => 'generic',
        'provider_class' => GenericProvider::class,
        'client_id' => 'spryker-backend-api',
        'client_secret' => 'test-client-secret',
        'redirect_route' => 'https://backend-api-client.example.com/auth/callback',
        'redirect_params' => [],
        'provider_options' => [
            'urlAuthorize' => 'https://identity-provider.example.com/authorize',
            'urlAccessToken' => 'https://identity-provider.example.com/token',
            'urlResourceOwnerDetails' => 'https://identity-provider.example.com/userinfo',
        ],
    ];

    protected OauthBackendApiBackendApiIntegrationTester $tester;

    public function testGivenTheGlueBackendBundleConfigurationWhenBootingTheKernelThenRegistersTheKnpuBundle(): void
    {
        // Act
        $bundleClasses = array_map(static fn (BundleInterface $bundle): string => $bundle::class, $this->getTestKernel()->getBundles());

        // Assert
        $this->assertContains(KnpUOAuth2ClientBundle::class, $bundleClasses);
    }

    public function testGivenAKnpuClientDeclaredForTheBackendApiWhenReadingTheKnpuClientRegistryThenReturnsTheClientByName(): void
    {
        // Arrange
        $this->tester->haveKnpuClients([IdentityProviderBackendApiHelper::IDENTITY_PROVIDER => static::GENERIC_KNPU_CLIENT_CONFIGURATION]);

        // Act
        $oauth2Client = $this->getGlueBackendKnpuClientRegistry()->getClient(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER);

        // Assert
        $this->assertInstanceOf(GenericProvider::class, $oauth2Client->getOAuth2Provider());
    }

    public function testGivenARegistryStubWhenReadingTheKnpuClientRegistryThenAnswersFromTheStub(): void
    {
        // Arrange
        $this->tester->setKnpuClientRegistry(Stub::makeEmpty(ClientRegistry::class, [
            'getEnabledClientKeys' => [static::STUB_CLIENT_NAME],
        ]));

        // Act
        $enabledClientKeys = $this->getGlueBackendKnpuClientRegistry()->getEnabledClientKeys();

        // Assert
        $this->assertSame([static::STUB_CLIENT_NAME], $enabledClientKeys);
    }

    protected function getGlueBackendKnpuClientRegistry(): ClientRegistry
    {
        $this->getTestKernel();

        return (new SecurityOauthKnpuBusinessFactory())->getOauthClientRegistry();
    }
}
