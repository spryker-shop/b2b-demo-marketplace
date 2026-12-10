<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use Spryker\ApiPlatform\Security\ApiUserProvider;
use Spryker\ApiPlatform\Security\GlueAuthenticationEntryPoint;
use Spryker\ApiPlatform\Security\OauthAuthenticator;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAccessDeniedHandler;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAuthenticationEntryPoint;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceAuthenticator;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceDelegatedIdentityProvider;
use SprykerFeature\Glue\AgenticCommerce\Security\AgenticCommerceRequestMatcher;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig;
use Symfony\Config\SecurityConfig;

return static function (SecurityConfig $security): void {
    $security->provider('api_oauth_provider')
        ->id(ApiUserProvider::class);
    $security->provider('agentic_commerce_provider')
        ->id(AgenticCommerceDelegatedIdentityProvider::class);

    // Delegated access tokens only; storefront tokens fail its signature check. Must stay before `main`.
    // Takes the protocol endpoints, every declared protected resource and every operation marked `agenticCommerce: true`.
    $security->firewall('agentic_commerce')
        ->requestMatcher(AgenticCommerceRequestMatcher::class)
        ->lazy(false)
        ->stateless(true)
        ->provider('agentic_commerce_provider')
        ->customAuthenticators([AgenticCommerceAuthenticator::class])
        ->entryPoint(AgenticCommerceAuthenticationEntryPoint::class)
        ->accessDeniedHandler(AgenticCommerceAccessDeniedHandler::class);

    $security->firewall('main')
        ->lazy(true)
        ->stateless(true)
        ->provider('api_oauth_provider')
        ->customAuthenticators([OauthAuthenticator::class])
        ->entryPoint(GlueAuthenticationEntryPoint::class);

    $security->accessControl()->path(AgenticCommerceConfig::PUBLIC_PROTOCOL_PATH_PATTERN)->roles(['PUBLIC_ACCESS']);
    // Every other path of the delegated access firewall: its authenticator already refuses a call without a valid token, this rule keeps it so.
    $security->accessControl()->requestMatcher(AgenticCommerceRequestMatcher::class)->roles(['IS_AUTHENTICATED']);

    // Public by default - individual resources use security expressions for authorization
    $security->accessControl()
        ->path('^/')
        ->roles(['PUBLIC_ACCESS']);
};
