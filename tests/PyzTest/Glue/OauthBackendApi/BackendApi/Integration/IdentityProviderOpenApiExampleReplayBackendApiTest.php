<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\BackendApi\Integration;

use PyzTest\Glue\OauthBackendApi\Helper\IdentityProviderBackendApiHelper;
use PyzTest\Glue\OauthBackendApi\OauthBackendApiBackendApiIntegrationTester;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every identity provider operation against an enabled provider and its
 * approved redirect URI, so the examples reach the processors instead of stopping at the provider or redirect URI check.
 *
 * The replay base class extends the Storefront test case and reads its API type and base URL from the overridable
 * constants below, so it serves the Backend API with them.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group Integration
 * @group IdentityProviderOpenApiExampleReplayBackendApiTest
 * Add your own group annotations below this line
 */
#[\Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples('identity-providers', 'identity-provider-authorization-requests', 'identity-provider-access-tokens')]
class IdentityProviderOpenApiExampleReplayBackendApiTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string DEFAULT_BASE_URL = 'http://glue-backend.eu.spryker.local';

    protected const string API_TYPE = 'Backend';

    protected const string URI_VARIABLE_IDENTITY_PROVIDER = 'identityProvider';

    protected const string BODY_ATTRIBUTE_REDIRECT_URI = 'redirectUri';

    protected OauthBackendApiBackendApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        return new OpenApiExampleReplayContext(
            [static::URI_VARIABLE_IDENTITY_PROVIDER => IdentityProviderBackendApiHelper::IDENTITY_PROVIDER],
            [],
            [static::BODY_ATTRIBUTE_REDIRECT_URI => IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI],
        );
    }
}
