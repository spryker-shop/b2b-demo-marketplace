<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\MultiFactorAuthBackend\BackendApi\Integration;

use Generated\Shared\Transfer\OauthAccessTokenValidationRequestTransfer;
use Generated\Shared\Transfer\UserTransfer;
use PyzTest\Glue\MultiFactorAuthBackend\AbstractMultiFactorAuthBackendApiTestCase;
use PyzTest\Glue\MultiFactorAuthBackend\Helper\MultiFactorAuthBackendApiHelper;
use PyzTest\Glue\OauthBackendApi\Helper\IdentityProviderBackendApiHelper;
use Spryker\Glue\MultiFactorAuth\MultiFactorAuthConfig;
use Spryker\Zed\Kernel\Locator;
use Spryker\Zed\Oauth\Business\OauthFacadeInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `X-MFA-Code` step-up treats a token from the identity provider sign-in like a password token of the same user.
 *
 * The lane stubs the token validation of the request, so each test validates the issued token with the real Oauth
 * facade and acts with the user and the scopes that the token carries.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group MultiFactorAuthBackend
 * @group BackendApi
 * @group Integration
 * @group IdentityProviderTokenMultiFactorAuthBackendApiTest
 * Add your own group annotations below this line
 */
class IdentityProviderTokenMultiFactorAuthBackendApiTest extends AbstractMultiFactorAuthBackendApiTestCase
{
    protected const string TOKEN_KIND_IDENTITY_PROVIDER = 'identity provider';

    protected const string TOKEN_KIND_PASSWORD = 'password';

    protected const string PASSWORD = 'Change123!';

    protected const string URI_IDENTITY_PROVIDER_ACCESS_TOKENS = '/identity-providers/%s/access-tokens';

    protected const string RESOURCE_IDENTITY_PROVIDER_ACCESS_TOKENS = 'identity-provider-access-tokens';

    protected const string URI_TOKEN = '/token';

    protected const string RESOURCE_TOKENS = 'tokens';

    protected const string CODE = 'b2f6c1d0-6a5c-4c55-9a52-1e2b3c4d5e6f.9f8e7d6c';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string CLAIM_ID_USER = 'id_user';

    /**
     * @return array<string, array{string}>
     */
    public static function tokenKindDataProvider(): array
    {
        return [
            static::TOKEN_KIND_IDENTITY_PROVIDER => [static::TOKEN_KIND_IDENTITY_PROVIDER],
            static::TOKEN_KIND_PASSWORD => [static::TOKEN_KIND_PASSWORD],
        ];
    }

    /**
     * @dataProvider tokenKindDataProvider
     */
    public function testGivenATokenOfAUserWithAnActivatedTypeWhenWritingToAProtectedResourceWithoutACodeThenItIsForbidden(string $tokenKind): void
    {
        // Arrange
        $this->tester->protectBackendResources([MultiFactorAuthConfig::RESOURCE_MULTI_FACTOR_AUTH_TRIGGER]);
        $userTransfer = $this->tester->haveUser([UserTransfer::PASSWORD => static::PASSWORD]);
        $this->tester->haveActivatedUserMultiFactorAuth($userTransfer);
        $this->actWithTokenOf($tokenKind, $userTransfer);

        // Act
        $response = $this->postMultiFactorAuth(
            MultiFactorAuthBackendApiHelper::URL_MULTI_FACTOR_AUTH_TRIGGER,
            MultiFactorAuthConfig::RESOURCE_MULTI_FACTOR_AUTH_TRIGGER,
            [static::ATTRIBUTE_TYPE => MultiFactorAuthBackendApiHelper::MULTI_FACTOR_AUTH_TYPE_EMAIL],
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_CODE_MISSING,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_CODE_MISSING,
        );
    }

    /**
     * @dataProvider tokenKindDataProvider
     */
    public function testGivenATokenOfAUserWithAnActivatedTypeWhenWritingToAProtectedResourceWithAValidCodeThenItPasses(string $tokenKind): void
    {
        // Arrange
        $this->tester->protectBackendResources([MultiFactorAuthConfig::RESOURCE_MULTI_FACTOR_AUTH_TRIGGER]);
        $userTransfer = $this->tester->haveUser([UserTransfer::PASSWORD => static::PASSWORD]);
        $this->tester->haveActivatedUserMultiFactorAuth($userTransfer);
        $this->actWithTokenOf($tokenKind, $userTransfer);
        $code = $this->tester->haveSentUserMultiFactorAuthCode($userTransfer);

        // Act
        $response = $this->postMultiFactorAuth(
            MultiFactorAuthBackendApiHelper::URL_MULTI_FACTOR_AUTH_TRIGGER,
            MultiFactorAuthConfig::RESOURCE_MULTI_FACTOR_AUTH_TRIGGER,
            [static::ATTRIBUTE_TYPE => MultiFactorAuthBackendApiHelper::MULTI_FACTOR_AUTH_TYPE_EMAIL],
            $this->createMultiFactorAuthCodeHeader($code),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    protected function actWithTokenOf(string $tokenKind, UserTransfer $userTransfer): void
    {
        $accessToken = $tokenKind === static::TOKEN_KIND_IDENTITY_PROVIDER
            ? $this->issueIdentityProviderToken($userTransfer)
            : $this->issuePasswordToken($userTransfer);

        $oauthAccessTokenValidationResponseTransfer = $this->getOauthFacade()->validateAccessToken(
            (new OauthAccessTokenValidationRequestTransfer())->setAccessToken($accessToken)->setType(static::TOKEN_TYPE_BEARER),
        );

        $this->assertTrue((bool)$oauthAccessTokenValidationResponseTransfer->getIsValid());
        $this->assertSame(
            $userTransfer->getIdUserOrFail(),
            json_decode((string)$oauthAccessTokenValidationResponseTransfer->getOauthUserId(), true)[static::CLAIM_ID_USER] ?? null,
        );

        $this->tester->actingWithScopes($oauthAccessTokenValidationResponseTransfer->getOauthScopes(), $userTransfer);
    }

    protected function issueIdentityProviderToken(UserTransfer $userTransfer): string
    {
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(
            uniqid('external-', true),
            $userTransfer->getUsernameOrFail(),
        ));

        return $this->postForAccessToken(
            sprintf(static::URI_IDENTITY_PROVIDER_ACCESS_TOKENS, IdentityProviderBackendApiHelper::IDENTITY_PROVIDER),
            $this->encodeJsonApiBody(static::RESOURCE_IDENTITY_PROVIDER_ACCESS_TOKENS, [
                'code' => static::CODE,
                'codeVerifier' => static::CODE_VERIFIER,
                'redirectUri' => IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI,
            ]),
        );
    }

    protected function issuePasswordToken(UserTransfer $userTransfer): string
    {
        return $this->postForAccessToken(static::URI_TOKEN, $this->encodeJsonApiBody(static::RESOURCE_TOKENS, [
            'username' => $userTransfer->getUsernameOrFail(),
            'password' => static::PASSWORD,
        ]));
    }

    protected function postForAccessToken(string $uri, string $body): string
    {
        $response = $this->handleApiRequest('POST', $uri, $body);

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return $this->getResourceAttributes($response)['accessToken'];
    }

    protected function getOauthFacade(): OauthFacadeInterface
    {
        /** @var \Generated\Zed\Ide\AutoCompletion&\Spryker\Shared\Kernel\LocatorLocatorInterface $locator */
        $locator = Locator::getInstance();

        return $locator->oauth()->facade();
    }
}
