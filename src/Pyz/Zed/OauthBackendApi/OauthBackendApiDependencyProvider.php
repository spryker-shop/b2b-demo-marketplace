<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\OauthBackendApi;

use Spryker\Zed\OauthBackendApi\OauthBackendApiDependencyProvider as SprykerOauthBackendApiDependencyProvider;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\OauthBackendApi\KnpuUserIdentityProviderAuthorizationStrategyPlugin;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\OauthBackendApi\KnpuUserIdentityProviderClientStrategyPlugin;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\OauthBackendApi\KnpuUserIdentityProviderPlugin;

class OauthBackendApiDependencyProvider extends SprykerOauthBackendApiDependencyProvider
{
    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface>
     */
    protected function getUserIdentityProviderPlugins(): array
    {
        return [
            new KnpuUserIdentityProviderPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface>
     */
    protected function getIdentityProviderAuthorizationStrategyPlugins(): array
    {
        return [
            new KnpuUserIdentityProviderAuthorizationStrategyPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface>
     */
    protected function getIdentityProviderClientStrategyPlugins(): array
    {
        return [
            new KnpuUserIdentityProviderClientStrategyPlugin(),
        ];
    }
}
