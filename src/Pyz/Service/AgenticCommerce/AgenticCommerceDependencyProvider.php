<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\AgenticCommerce;

use SprykerFeature\Service\AgenticCommerce\AgenticCommerceDependencyProvider as SprykerAgenticCommerceDependencyProvider;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\CommerceAgenticCommerceMcpToolScopeProviderPlugin;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\McpAgenticCommerceProtectedResourceProviderPlugin;
use SprykerFeature\Service\AgenticCommerce\Plugin\AgenticCommerce\PrincipalAgenticCommerceProtectedResourceProviderPlugin;

class AgenticCommerceDependencyProvider extends SprykerAgenticCommerceDependencyProvider
{
    /**
     * @return list<\SprykerFeature\Service\AgenticCommerce\Dependency\Plugin\AgenticCommerceProtectedResourceProviderPluginInterface>
     */
    protected function getAgenticCommerceProtectedResourceProviderPlugins(): array
    {
        return [
            new PrincipalAgenticCommerceProtectedResourceProviderPlugin(),
            new McpAgenticCommerceProtectedResourceProviderPlugin(),
        ];
    }

    /**
     * @return list<\SprykerFeature\Service\AgenticCommerce\Dependency\Plugin\AgenticCommerceMcpToolScopeProviderPluginInterface>
     */
    protected function getAgenticCommerceMcpToolScopeProviderPlugins(): array
    {
        return [
            new CommerceAgenticCommerceMcpToolScopeProviderPlugin(),
        ];
    }
}
