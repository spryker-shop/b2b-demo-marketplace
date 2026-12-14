<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\Helper;

use Generated\Shared\Transfer\UserTransfer;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Orm\Zed\SecurityOauthKnpu\Persistence\SpyOauthKnpuUserIdentity;
use Orm\Zed\SecurityOauthKnpu\Persistence\SpyOauthKnpuUserIdentityQuery;
use Spryker\Zed\SecurityOauthKnpu\SecurityOauthKnpuConfig;

class IdentityProviderBackendApiHelper extends AbstractIdentityProviderApiHelper
{
    public const string IDENTITY_PROVIDER = 'sso_backend_api_test';

    public const string STOREFRONT_API_IDENTITY_PROVIDER = 'sso_api_test';

    public const string APPROVED_REDIRECT_URI = 'https://admin-tool.example.com/auth/callback';

    public const string APPROVED_APP_REDIRECT_URI = 'com.example.admin:/oauth2redirect';

    public const string STATE_PREFIX = 'kcb';

    /**
     * @param list<string> $redirectUris
     */
    public function haveBackendApiIdentityProvider(
        string $clientName = self::IDENTITY_PROVIDER,
        array $redirectUris = [self::APPROVED_REDIRECT_URI, self::APPROVED_APP_REDIRECT_URI],
    ): void {
        $this->saveProviders(SecurityOauthKnpuConfig::CONFIGURATION_KEY_BACKEND_API_PROVIDERS, [
            $this->createProvider($clientName, static::STATE_PREFIX, $redirectUris),
        ]);
    }

    public function haveGlobalStorefrontApiIdentityProvider(string $clientName = self::STOREFRONT_API_IDENTITY_PROVIDER): void
    {
        $this->saveProviders(SecurityOauthKnpuConfig::CONFIGURATION_KEY_STOREFRONT_API_PROVIDERS, [[
            static::PROVIDER_KEY_CLIENT_NAME => $clientName,
            static::PROVIDER_KEY_REDIRECT_URIS => [static::APPROVED_REDIRECT_URI],
        ]]);
    }

    public function haveUserIdentity(UserTransfer $userTransfer, string $externalId, string $provider = self::IDENTITY_PROVIDER): void
    {
        $userIdentityEntity = new SpyOauthKnpuUserIdentity();
        $userIdentityEntity->setFkUser($userTransfer->getIdUserOrFail());
        $userIdentityEntity->setProvider($provider);
        $userIdentityEntity->setExternalId($externalId);
        $userIdentityEntity->setEmail($userTransfer->getUsernameOrFail());
        $userIdentityEntity->save();
    }

    public function findIdUserOfIdentity(string $externalId, string $provider = self::IDENTITY_PROVIDER): ?int
    {
        return SpyOauthKnpuUserIdentityQuery::create()
            ->filterByProvider($provider)
            ->filterByExternalId($externalId)
            ->findOne()
            ?->getFkUser();
    }

    /**
     * @return list<string>
     */
    protected function getDefaultEnabledClientKeys(): array
    {
        return [static::IDENTITY_PROVIDER, static::STOREFRONT_API_IDENTITY_PROVIDER];
    }

    protected function setKnpuClientRegistry(ClientRegistry $clientRegistry): void
    {
        $this->getKnpuClientRegistryHelper()->setKnpuClientRegistry($clientRegistry);
    }

    protected function getKnpuClientRegistryHelper(): KnpuClientRegistryHelper
    {
        /** @var \PyzTest\Glue\OauthBackendApi\Helper\KnpuClientRegistryHelper $knpuClientRegistryHelper */
        $knpuClientRegistryHelper = $this->getModule('\\' . KnpuClientRegistryHelper::class);

        return $knpuClientRegistryHelper;
    }
}
