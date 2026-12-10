<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\AgenticCommerce;

use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceDependencyProvider as SprykerAgenticCommerceDependencyProvider;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCartScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCatalogScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCompanyUserPrincipalResolverPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceCustomerPrincipalResolverPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommerceOrderScopeProviderPlugin;
use SprykerFeature\Zed\AgenticCommerce\Communication\Plugin\AgenticCommerce\AgenticCommercePrincipalScopeProviderPlugin;

class AgenticCommerceDependencyProvider extends SprykerAgenticCommerceDependencyProvider
{
    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommercePrincipalResolverPluginInterface>
     */
    protected function getAgenticCommercePrincipalResolverPlugins(): array
    {
        return [
            new AgenticCommerceCompanyUserPrincipalResolverPlugin(),
            new AgenticCommerceCustomerPrincipalResolverPlugin(),
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceScopeFilterPluginInterface>
     */
    protected function getAgenticCommerceScopeFilterPlugins(): array
    {
        return [
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceScopeProviderPluginInterface>
     */
    protected function getAgenticCommerceScopeProviderPlugins(): array
    {
        return [
            new AgenticCommercePrincipalScopeProviderPlugin(),
            new AgenticCommerceCatalogScopeProviderPlugin(),
            new AgenticCommerceCompanyScopeProviderPlugin(),
            new AgenticCommerceCartScopeProviderPlugin(),
            new AgenticCommerceOrderScopeProviderPlugin(),
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentConstraintPluginInterface>
     */
    protected function getAgenticCommerceConsentConstraintPlugins(): array
    {
        return [
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderConstraintCheckerPluginInterface>
     */
    protected function getAgenticCommerceOrderConstraintCheckerPlugins(): array
    {
        return [
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceOrderPlacementCheckerPluginInterface>
     */
    protected function getAgenticCommerceOrderPlacementCheckerPlugins(): array
    {
        return [
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentEventRetentionPluginInterface>
     */
    protected function getAgenticCommerceConsentEventRetentionPlugins(): array
    {
        return [
        ];
    }

    /**
     * @return list<\SprykerFeature\Zed\AgenticCommerce\Dependency\Plugin\AgenticCommerceConsentPostRevokePluginInterface>
     */
    protected function getAgenticCommerceConsentPostRevokePlugins(): array
    {
        return [
        ];
    }
}
