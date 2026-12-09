<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Auth\StorefrontApi\Integration;

use PyzTest\Glue\Auth\AuthApiIntegrationTester;
use PyzTest\Glue\Auth\Helper\IdentityProviderStorefrontApiHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group IdentityProviderAuthorizationRequestsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class IdentityProviderAuthorizationRequestsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE = 'identity-provider-authorization-requests';

    protected const string URI = '/identity-providers/%s/authorization-requests';

    protected const string CODE_CHALLENGE = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

    protected const string ATTRIBUTE_AUTHORIZATION_URL = 'authorizationUrl';

    protected const string ATTRIBUTE_STATE = 'state';

    protected const string STATE_PATTERN = '/^kcs_[0-9a-f]{32}$/';

    protected const string ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected const string ERROR_DETAIL_REDIRECT_URI_NOT_APPROVED = 'Redirect URI is not approved for this identity provider.';

    protected AuthApiIntegrationTester $tester;

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenAnApprovedRedirectUriWhenPostAuthorizationRequestThenTheAuthorizationUrlCarriesTheRequestAndTheState(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_AUTHORIZATION_URL, static::ATTRIBUTE_STATE]);
        $attributes = $this->getResourceAttributes($response);
        $this->assertMatchesRegularExpression(static::STATE_PATTERN, $attributes[static::ATTRIBUTE_STATE]);
        $this->assertStringStartsWith(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER_AUTHORIZATION_URL . '?', $attributes[static::ATTRIBUTE_AUTHORIZATION_URL]);
        $this->assertAuthorizationUrlParameters($attributes[static::ATTRIBUTE_AUTHORIZATION_URL], [
            'response_type' => 'code',
            'client_id' => IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER_CLIENT_ID,
            'redirect_uri' => IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI,
            'scope' => IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER_SCOPE,
            'state' => $attributes[static::ATTRIBUTE_STATE],
            'code_challenge' => static::CODE_CHALLENGE,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function testGivenTwoAuthorizationRequestsWhenPostingThemThenEachGetsANewState(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $firstResponse = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);
        $secondResponse = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertNotSame(
            $this->getResourceAttributes($firstResponse)[static::ATTRIBUTE_STATE],
            $this->getResourceAttributes($secondResponse)[static::ATTRIBUTE_STATE],
        );
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_NOT_FOUND, '006')]
    public function testGivenAProviderOfTheBackendApiWhenPostAuthorizationRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::BACKEND_API_IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_NOT_FOUND, '006', static::ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND);
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_UNPROCESSABLE_ENTITY, '007')]
    public function testGivenAnUnapprovedRedirectUriWhenPostAuthorizationRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::UNAPPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_UNPROCESSABLE_ENTITY, '007', static::ERROR_DETAIL_REDIRECT_URI_NOT_APPROVED);
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-authorization-requests', 'redirectUri', 'NotBlank')]
    public function testGivenABlankRedirectUriWhenPostAuthorizationRequestThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-authorization-requests', 'redirectUri', 'Length.max')]
    public function testGivenATooLongRedirectUriWhenPostAuthorizationRequestThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAuthorizationRequest(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            sprintf('https://shop.example.com/%s', str_repeat('a', 2048)),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-authorization-requests', 'codeChallenge', 'NotBlank')]
    public function testGivenABlankCodeChallengeWhenPostAuthorizationRequestThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAuthorizationRequest(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'codeChallenge');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCodeChallengeDataProvider(): array
    {
        return [
            'plain text (PKCE method plain)' => ['plain-text-challenge'],
            'one character too short' => [substr(static::CODE_CHALLENGE, 0, 42)],
            'one character too long' => [static::CODE_CHALLENGE . 'A'],
            'base64 padding' => [substr(static::CODE_CHALLENGE, 0, 42) . '='],
        ];
    }

    /**
     * Only the 43-character base64url form of an S256 challenge is accepted.
     *
     * @dataProvider invalidCodeChallengeDataProvider
     */
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/authorization-requests', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-authorization-requests', 'codeChallenge', 'Regex')]
    public function testGivenAnInvalidCodeChallengeWhenPostAuthorizationRequestThenItRespondsUnprocessableEntity(string $codeChallenge): void
    {
        // Act
        $response = $this->postAuthorizationRequest(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI,
            $codeChallenge,
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, 'codeChallenge');
    }

    protected function postAuthorizationRequest(string $identityProvider, string $redirectUri, string $codeChallenge = self::CODE_CHALLENGE): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI, $identityProvider),
            $this->encodeJsonApiBody(static::RESOURCE_TYPE, [
                'redirectUri' => $redirectUri,
                'codeChallenge' => $codeChallenge,
            ]),
        );
    }

    /**
     * @param array<string, string> $expectedParameters
     */
    protected function assertAuthorizationUrlParameters(string $authorizationUrl, array $expectedParameters): void
    {
        parse_str((string)parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationUrlParameters);

        foreach ($expectedParameters as $name => $expectedValue) {
            $this->assertSame($expectedValue, $authorizationUrlParameters[$name] ?? null, $name);
        }
    }
}
