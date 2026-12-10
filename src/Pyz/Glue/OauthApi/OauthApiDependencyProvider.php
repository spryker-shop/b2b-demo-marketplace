<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Glue\OauthApi;

use Spryker\Glue\OauthApi\OauthApiDependencyProvider as SprykerOauthApiDependencyProvider;
use SprykerFeature\Glue\AgenticCommerce\Plugin\OauthApi\AgenticCommerceAccessTokenValidationExcludedPathPatternProviderPlugin;

class OauthApiDependencyProvider extends SprykerOauthApiDependencyProvider
{
    /**
     * @return list<\Spryker\Glue\OauthExtension\Dependency\Plugin\AccessTokenValidationExcludedPathPatternProviderPluginInterface>
     */
    protected function getAccessTokenValidationExcludedPathPatternProviderPlugins(): array
    {
        return [
            new AgenticCommerceAccessTokenValidationExcludedPathPatternProviderPlugin(),
        ];
    }
}
