<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\AuthRestApi;

use Spryker\Zed\AuthRestApi\AuthRestApiDependencyProvider as SprykerAuthRestApiDependencyProvider;
use Spryker\Zed\CartsRestApi\Communication\Plugin\AuthRestApi\UpdateGuestQuoteToCustomerQuotePostAuthPlugin;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\AuthRestApi\KnpuCustomerIdentityProviderAuthorizationStrategyPlugin;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\AuthRestApi\KnpuCustomerIdentityProviderClientStrategyPlugin;
use Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\AuthRestApi\KnpuCustomerIdentityProviderPlugin;

class AuthRestApiDependencyProvider extends SprykerAuthRestApiDependencyProvider
{
    /**
     * @return array<\Spryker\Zed\AuthRestApiExtension\Dependency\Plugin\PostAuthPluginInterface>
     */
    protected function getPostAuthPlugins(): array
    {
        return [
            new UpdateGuestQuoteToCustomerQuotePostAuthPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\AuthRestApiExtension\Dependency\Plugin\CustomerIdentityProviderPluginInterface>
     */
    protected function getCustomerIdentityProviderPlugins(): array
    {
        return [
            new KnpuCustomerIdentityProviderPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\AuthRestApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface>
     */
    protected function getIdentityProviderAuthorizationStrategyPlugins(): array
    {
        return [
            new KnpuCustomerIdentityProviderAuthorizationStrategyPlugin(),
        ];
    }

    /**
     * @return list<\Spryker\Zed\AuthRestApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface>
     */
    protected function getIdentityProviderClientStrategyPlugins(): array
    {
        return [
            new KnpuCustomerIdentityProviderClientStrategyPlugin(),
        ];
    }
}
