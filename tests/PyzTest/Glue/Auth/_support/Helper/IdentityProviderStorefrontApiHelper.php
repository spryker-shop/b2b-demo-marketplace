<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Auth\Helper;

use Codeception\Stub;
use Codeception\TestInterface;
use Generated\Shared\Transfer\StoreTransfer;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use PyzTest\Glue\OauthBackendApi\Helper\AbstractIdentityProviderApiHelper;
use PyzTest\Glue\OauthBackendApi\Helper\SwappableKnpuClientRegistry;
use Spryker\Shared\Kernel\Container\GlobalContainer;
use Spryker\Zed\SecurityOauthKnpu\SecurityOauthKnpuConfig;

class IdentityProviderStorefrontApiHelper extends AbstractIdentityProviderApiHelper
{
    public const string IDENTITY_PROVIDER = 'sso_api_test';

    public const string BACKEND_API_IDENTITY_PROVIDER = 'sso_backend_api_test';

    public const string APPROVED_REDIRECT_URI = 'com.example.shop:/oauth2redirect';

    public const string UNAPPROVED_REDIRECT_URI = 'https://attacker.example.com/callback';

    public const string STATE_PREFIX = 'kcs';

    /**
     * @uses \Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\Application\OauthKnpuApplicationPlugin::SERVICE_OAUTH_CLIENT_REGISTRY
     */
    protected const string SERVICE_OAUTH_CLIENT_REGISTRY = 'oauth.client_registry';

    protected ?SwappableKnpuClientRegistry $swappableKnpuClientRegistry = null;

    public function _before(TestInterface $test): void
    {
        parent::_before($test);

        $this->getSwappableKnpuClientRegistry()->setDelegate(null);
    }

    /**
     * The Storefront API reads the providers of the current store, so the value is also written for every store:
     * a store value already in the database, as on a local environment, would otherwise win over the global one.
     *
     * @param list<string> $redirectUris
     */
    public function haveStorefrontApiIdentityProvider(
        string $clientName = self::IDENTITY_PROVIDER,
        array $redirectUris = [self::APPROVED_REDIRECT_URI],
    ): void {
        $this->saveProviders(
            SecurityOauthKnpuConfig::CONFIGURATION_KEY_STOREFRONT_API_PROVIDERS,
            [$this->createProvider($clientName, static::STATE_PREFIX, $redirectUris)],
            $this->getStoreNames(),
        );
    }

    public function haveBackendApiIdentityProvider(string $clientName = self::BACKEND_API_IDENTITY_PROVIDER): void
    {
        $this->saveProviders(SecurityOauthKnpuConfig::CONFIGURATION_KEY_BACKEND_API_PROVIDERS, [
            $this->createProvider($clientName, static::STATE_PREFIX, [static::APPROVED_REDIRECT_URI]),
        ]);
    }

    /**
     * @return list<string>
     */
    protected function getDefaultEnabledClientKeys(): array
    {
        return [static::IDENTITY_PROVIDER, static::BACKEND_API_IDENTITY_PROVIDER];
    }

    /**
     * Zed runs in the test process and reads the registry as an application service of the global container,
     * which the Glue Storefront application does not provide.
     */
    protected function setKnpuClientRegistry(ClientRegistry $clientRegistry): void
    {
        $this->getSwappableKnpuClientRegistry()->setDelegate($clientRegistry);

        $container = (new GlobalContainer())->getContainer();

        if ($container->has(static::SERVICE_OAUTH_CLIENT_REGISTRY)) {
            return;
        }

        $container->set(static::SERVICE_OAUTH_CLIENT_REGISTRY, $this->getSwappableKnpuClientRegistry());
    }

    /**
     * @return list<string>
     */
    protected function getStoreNames(): array
    {
        return array_values(array_map(
            static fn (StoreTransfer $storeTransfer): string => $storeTransfer->getNameOrFail(),
            $this->getLocator()->store()->facade()->getAllStores(),
        ));
    }

    protected function getSwappableKnpuClientRegistry(): SwappableKnpuClientRegistry
    {
        if ($this->swappableKnpuClientRegistry === null) {
            $this->swappableKnpuClientRegistry = new SwappableKnpuClientRegistry(
                static fn (): ClientRegistry => Stub::makeEmpty(ClientRegistry::class, ['getEnabledClientKeys' => []]),
            );
        }

        return $this->swappableKnpuClientRegistry;
    }
}
