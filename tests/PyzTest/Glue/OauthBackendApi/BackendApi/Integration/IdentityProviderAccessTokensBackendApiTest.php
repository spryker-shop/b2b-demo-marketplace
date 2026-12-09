<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\BackendApi\Integration;

use ArrayObject;
use Generated\Shared\Transfer\UserConditionsTransfer;
use Generated\Shared\Transfer\UserCriteriaTransfer;
use Generated\Shared\Transfer\UserTransfer;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use PyzTest\Glue\OauthBackendApi\Helper\IdentityProviderBackendApiHelper;
use PyzTest\Glue\OauthBackendApi\OauthBackendApiBackendApiIntegrationTester;
use Spryker\Client\SecurityBlocker\SecurityBlockerConfig;
use SprykerTest\ApiPlatform\Test\BackendApiTestCase;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs the real Zed flow in the Glue Backend process: provider and redirect URI checks, the code exchange through the
 * KnpU client, the user resolution and the token issuing. The KnpU client registry is replaced by one whose client
 * answers from a queue of identity provider HTTP responses.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group Integration
 * @group IdentityProviderAccessTokensBackendApiTest
 * Add your own group annotations below this line
 */
class IdentityProviderAccessTokensBackendApiTest extends BackendApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE = 'identity-provider-access-tokens';

    protected const string URI = '/identity-providers/%s/access-tokens';

    protected const string URI_TOKEN = '/token';

    protected const string RESOURCE_TYPE_TOKENS = 'tokens';

    protected const string CODE = 'b2f6c1d0-6a5c-4c55-9a52-1e2b3c4d5e6f.9f8e7d6c';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string PASSWORD = 'Change123!';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string USER_STATUS_BLOCKED = 'blocked';

    protected const string USER_STATUS_ACTIVE = 'active';

    protected const string AUDIT_LOG_ACTION_SUCCESSFUL_LOGIN = 'Successful Login';

    protected const string AUDIT_LOG_ACTION_FAILED_LOGIN = 'Failed Login';

    protected const string AUDIT_LOG_TAG_SUCCESSFUL_LOGIN = 'successful_login';

    protected const string AUDIT_LOG_TAG_FAILED_LOGIN = 'failed_login';

    protected const string AUDIT_LOG_CONTEXT_TAGS = 'tags';

    protected const string AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER = 'identity_provider';

    protected const string ATTRIBUTE_ACCESS_TOKEN = 'accessToken';

    protected const string ATTRIBUTE_TOKEN_TYPE = 'tokenType';

    protected const string ATTRIBUTE_EXPIRES_IN = 'expiresIn';

    protected const string JWT_CLAIM_SUBJECT = 'sub';

    protected const string JWT_CLAIM_SCOPES = 'scopes';

    protected const string SCOPE_BACK_OFFICE_USER = 'back-office-user';

    protected const string SCOPE_MERCHANT_USER = 'merchant-user';

    protected const string SCOPE_WAREHOUSE_USER = 'warehouse-user';

    protected const string URI_OWN_MERCHANT_PROFILE = '/merchant-profile';

    protected const string URI_CATEGORIES = '/categories';

    protected const string SUBJECT_KEY_ID_USER = 'id_user';

    protected const string ERROR_DETAIL_AUTHENTICATION_FAILED = 'Failed to authenticate user.';

    protected const string ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected const string ERROR_DETAIL_REDIRECT_URI_NOT_APPROVED = 'Redirect URI is not approved for this identity provider.';

    protected const string HEADER_PRAGMA = 'Pragma';

    protected const string CACHE_CONTROL_DIRECTIVE_NO_STORE = 'no-store';

    protected const string PRAGMA_NO_CACHE = 'no-cache';

    protected OauthBackendApiBackendApiIntegrationTester $tester;

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenABackOfficeUserWhenPostAccessTokenThenAnAccessTokenOnlyIsIssued(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $this->haveSignInOf($userTransfer);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_TOKEN_TYPE => static::TOKEN_TYPE_BEARER]);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_ACCESS_TOKEN, static::ATTRIBUTE_EXPIRES_IN]);
        $this->assertSame(
            [static::ATTRIBUTE_ACCESS_TOKEN, static::ATTRIBUTE_TOKEN_TYPE, static::ATTRIBUTE_EXPIRES_IN],
            array_keys($this->getResourceAttributes($response)),
        );
        $this->assertContains(static::SCOPE_BACK_OFFICE_USER, $this->decodeClaim($response, static::JWT_CLAIM_SCOPES));
    }

    public function testGivenASuccessfulSignInWhenPostAccessTokenThenTheResponseForbidsCachingTheToken(): void
    {
        // Arrange
        $this->haveSignInOf($this->tester->haveUser());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue($response->headers->hasCacheControlDirective(static::CACHE_CONTROL_DIRECTIVE_NO_STORE));
        $this->assertSame(static::PRAGMA_NO_CACHE, $response->headers->get(static::HEADER_PRAGMA));
    }

    public function testGivenABackOfficeUserWhenPostAccessTokenThenTheTokenHasTheSubjectAndScopesOfAPasswordToken(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser([UserTransfer::PASSWORD => static::PASSWORD]);
        $this->haveSignInOf($userTransfer);
        $passwordTokenResponse = $this->postPasswordToken($userTransfer);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertEquals($this->decodeClaim($passwordTokenResponse, static::JWT_CLAIM_SUBJECT), $this->decodeClaim($response, static::JWT_CLAIM_SUBJECT));
        $this->assertEqualsCanonicalizing($this->decodeClaim($passwordTokenResponse, static::JWT_CLAIM_SCOPES), $this->decodeClaim($response, static::JWT_CLAIM_SCOPES));
    }

    public function testGivenAValidAuthorizationCodeWhenPostAccessTokenThenTheCodeTheVerifierAndTheRedirectUriAreSentToTheIdentityProvider(): void
    {
        // Arrange
        $identityProviderRequests = $this->haveSignInOf($this->tester->haveUser());

        // Act
        $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertGreaterThanOrEqual(1, count($identityProviderRequests));
        parse_str((string)$this->getIdentityProviderRequest($identityProviderRequests, 0)->getBody(), $tokenRequestParameters);
        $this->assertSame(static::CODE, $tokenRequestParameters['code'] ?? null);
        $this->assertSame(static::CODE_VERIFIER, $tokenRequestParameters['code_verifier'] ?? null);
        $this->assertSame(IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, $tokenRequestParameters['redirect_uri'] ?? null);
    }

    public function testGivenAMerchantUserWhenPostAccessTokenThenTheTokenScopesReachTheMerchantPathsOnly(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $this->tester->haveMerchantUser($this->tester->haveActiveMerchantWithStore(), $userTransfer);
        $this->haveSignInOf($userTransfer);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $scopes = $this->decodeClaim($response, static::JWT_CLAIM_SCOPES);
        $this->assertContains(static::SCOPE_MERCHANT_USER, $scopes);
        $this->assertNotContains(static::SCOPE_BACK_OFFICE_USER, $scopes);
        $this->tester->actingWithScopes($scopes, $userTransfer);
        $this->assertRespondsWithStatus($this->tester->handleApiRequest('GET', static::URI_OWN_MERCHANT_PROFILE), Response::HTTP_OK);
        $this->assertRespondsWithStatus($this->tester->handleApiRequest('GET', static::URI_CATEGORIES), Response::HTTP_FORBIDDEN);
    }

    public function testGivenAWarehouseUserWhenPostAccessTokenThenTheTokenHasTheWarehouseUserScopeOfAPasswordToken(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser([UserTransfer::PASSWORD => static::PASSWORD, UserTransfer::IS_WAREHOUSE_USER => true]);
        $this->haveSignInOf($userTransfer);
        $passwordTokenResponse = $this->postPasswordToken($userTransfer);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $scopes = $this->decodeClaim($response, static::JWT_CLAIM_SCOPES);
        $this->assertContains(static::SCOPE_WAREHOUSE_USER, $scopes);
        $this->assertEqualsCanonicalizing($this->decodeClaim($passwordTokenResponse, static::JWT_CLAIM_SCOPES), $scopes);
    }

    /**
     * Pins the authentication strategy of the project config, which accepts only existing users: an email the identity
     * provider proves and no user holds gets no token, and no user is created.
     */
    public function testGivenAnEmailOfNoUserWhenPostAccessTokenThenItRespondsUnauthorizedAndNoUserIsCreated(): void
    {
        // Arrange
        $email = sprintf('sso-%s@spryker.test', uniqid());
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(uniqid('external-', true), $email));

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
        $this->assertNull($this->findUserByUsername($email));
    }

    public function testGivenAUserWithAnIdentityWhenTheIdentityProviderReturnsAnotherEmailThenTheTokenIsForTheLinkedUser(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $externalId = uniqid('external-', true);
        $this->tester->haveUserIdentity($userTransfer, $externalId);
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(
            $externalId,
            sprintf('%s@spryker.test', uniqid('renamed-', true)),
        ));

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($userTransfer->getIdUser(), $this->getSubjectIdUser($response));
    }

    public function testGivenASignInByEmailWhenPostAccessTokenThenTheIdentityIsLinkedToTheUser(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $externalId = uniqid('external-', true);
        $this->haveSignInOf($userTransfer, $externalId);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($userTransfer->getIdUser(), $this->tester->findIdUserOfIdentity($externalId));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNAUTHORIZED, '003')]
    public function testGivenTheIdentityProviderRejectsTheCodeWhenPostAccessTokenThenItRespondsUnauthorizedWithoutTheIdentityProviderError(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_UNAUTHORIZED, '003', static::ERROR_DETAIL_AUTHENTICATION_FAILED);
        $this->assertStringNotContainsString(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER_ERROR_DESCRIPTION, (string)$response->getContent());
    }

    public function testGivenAnUnreachableIdentityProviderWhenPostAccessTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub([
            new ConnectException('Connection refused', new Request('POST', IdentityProviderBackendApiHelper::IDENTITY_PROVIDER_AUTHORIZATION_URL)),
        ]);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    public function testGivenAResourceOwnerWithoutAnEmailWhenPostAccessTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(uniqid('external-', true), null));

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    public function testGivenAnInactiveUserWithAnIdentityWhenPostAccessTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser([UserTransfer::STATUS => static::USER_STATUS_BLOCKED]);
        $externalId = uniqid('external-', true);
        $this->tester->haveUserIdentity($userTransfer, $externalId);
        $this->haveSignInOf($userTransfer, $externalId);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_NOT_FOUND, '006')]
    public function testGivenAProviderOfTheStorefrontApiWhenPostAccessTokenThenItRespondsNotFoundWithoutCallingTheIdentityProvider(): void
    {
        // Arrange
        $this->tester->haveGlobalStorefrontApiIdentityProvider();
        $identityProviderRequests = $this->haveSignInOf($this->tester->haveUser());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::STOREFRONT_API_IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_NOT_FOUND, '006', static::ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND);
        $this->assertCount(0, $identityProviderRequests);
    }

    public function testGivenAProviderWithoutAKnpuClientInTheGlueBackendWhenPostAccessTokenThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub([], []);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, '006');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, '007')]
    public function testGivenAnUnapprovedRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntityWithoutCallingTheIdentityProvider(): void
    {
        // Arrange
        $identityProviderRequests = $this->haveSignInOf($this->tester->haveUser());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, 'https://admin-tool.example.com/auth/callback/');

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_UNPROCESSABLE_ENTITY, '007', static::ERROR_DETAIL_REDIRECT_URI_NOT_APPROVED);
        $this->assertCount(0, $identityProviderRequests);
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_TOO_MANY_REQUESTS, '4401')]
    public function testGivenTheLimitOfRejectedSignInsIsReachedWhenPostAccessTokenThenItRespondsTooManyRequestsWithoutCallingTheIdentityProvider(): void
    {
        // Arrange
        $numberOfAttempts = $this->getSignInBlockingNumberOfAttempts();
        $identityProviderRequests = $this->haveRejectedSignIns($numberOfAttempts);

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_TOO_MANY_REQUESTS, '4401');
        $this->assertCount($numberOfAttempts, $identityProviderRequests);
    }

    public function testGivenASuccessfulSignInWhenPostAccessTokenThenTheSecurityChannelGetsASuccessfulLoginRecord(): void
    {
        // Arrange
        $this->haveSignInOf($this->tester->haveUser());
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame([[
            static::AUDIT_LOG_ACTION_SUCCESSFUL_LOGIN,
            [static::AUDIT_LOG_CONTEXT_TAGS => [static::AUDIT_LOG_TAG_SUCCESSFUL_LOGIN], static::AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER => IdentityProviderBackendApiHelper::IDENTITY_PROVIDER],
        ]], $this->getAuditLogEntries($auditLogRecords));
    }

    /**
     * @return array<string, array{string, string, string, int}>
     */
    public static function failedSignInDataProvider(): array
    {
        return [
            'no active user' => [IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, static::USER_STATUS_BLOCKED, Response::HTTP_UNAUTHORIZED],
            'provider not enabled' => ['sso_backend_api_unknown', IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, static::USER_STATUS_ACTIVE, Response::HTTP_NOT_FOUND],
            'redirect URI not approved' => [IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, 'https://admin-tool.example.com/auth/callback/', static::USER_STATUS_ACTIVE, Response::HTTP_UNPROCESSABLE_ENTITY],
        ];
    }

    /**
     * @dataProvider failedSignInDataProvider
     */
    public function testGivenAFailedSignInWhenPostAccessTokenThenTheSecurityChannelGetsAFailedLoginRecordWithoutSecrets(
        string $identityProvider,
        string $redirectUri,
        string $userStatus,
        int $expectedStatus,
    ): void {
        // Arrange
        $this->haveSignInOf($this->tester->haveUser([UserTransfer::STATUS => $userStatus]));
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken($identityProvider, $redirectUri);

        // Assert
        $this->assertRespondsWithStatus($response, $expectedStatus);
        $this->assertSame([[
            static::AUDIT_LOG_ACTION_FAILED_LOGIN,
            [static::AUDIT_LOG_CONTEXT_TAGS => [static::AUDIT_LOG_TAG_FAILED_LOGIN], static::AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER => $identityProvider],
        ]], $this->getAuditLogEntries($auditLogRecords));
    }

    public function testGivenAnInvalidRequestWhenPostAccessTokenThenNoAuditRecordIsWritten(): void
    {
        // Arrange
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, '');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->assertSame([], $this->getAuditLogEntries($auditLogRecords));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'code', 'Length.max')]
    public function testGivenATooLongCodeWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, str_repeat('a', 8193));

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    public function testGivenACodeOfTheMaximumLengthWhenPostAccessTokenThenItPassesTheValidation(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, str_repeat('a', 8192));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'codeVerifier', 'NotBlank')]
    public function testGivenABlankCodeVerifierWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, static::CODE, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'codeVerifier');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCodeVerifierDataProvider(): array
    {
        return [
            'one character too short' => [str_repeat('a', 42)],
            'one character too long' => [str_repeat('a', 129)],
            'character outside the unreserved set' => [str_repeat('a', 42) . '+'],
        ];
    }

    /**
     * @dataProvider invalidCodeVerifierDataProvider
     */
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'codeVerifier', 'Regex')]
    public function testGivenAnInvalidCodeVerifierWhenPostAccessTokenThenItRespondsUnprocessableEntity(string $codeVerifier): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, static::CODE, $codeVerifier);

        // Assert
        $this->assertValidationFailedForAttribute($response, 'codeVerifier');
    }

    public function testGivenACodeVerifierOfTheMaximumLengthWhenPostAccessTokenThenItPassesTheValidation(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, static::CODE, str_repeat('a', 128));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'redirectUri', 'NotBlank')]
    public function testGivenABlankRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'redirectUri', 'Length.max')]
    public function testGivenATooLongRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(
            IdentityProviderBackendApiHelper::IDENTITY_PROVIDER,
            sprintf('%s/%s', IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI, str_repeat('a', 2048)),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    /**
     * @return \ArrayObject<int, array<string, mixed>>
     */
    protected function haveSignInOf(UserTransfer $userTransfer, ?string $externalId = null): ArrayObject
    {
        $this->tester->haveBackendApiIdentityProvider();

        return $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(
            $externalId ?? uniqid('external-', true),
            $userTransfer->getUsernameOrFail(),
        ));
    }

    /**
     * @return \ArrayObject<int, array<string, mixed>>
     */
    protected function haveRejectedSignIns(int $numberOfSignIns): ArrayObject
    {
        $this->tester->haveBackendApiIdentityProvider();
        $identityProviderRequests = $this->tester->haveIdentityProviderStub(array_merge(...array_map(
            fn (): array => $this->tester->createRejectedCodeIdentityProviderResponses(),
            range(1, $numberOfSignIns),
        )));

        for ($i = 0; $i < $numberOfSignIns; $i++) {
            $this->assertRespondsWithStatus(
                $this->postAccessToken(IdentityProviderBackendApiHelper::IDENTITY_PROVIDER, IdentityProviderBackendApiHelper::APPROVED_REDIRECT_URI),
                Response::HTTP_UNAUTHORIZED,
            );
        }

        return $identityProviderRequests;
    }

    /**
     * The identity provider sign-in counter has no settings of its own, so the default settings apply.
     */
    protected function getSignInBlockingNumberOfAttempts(): int
    {
        return (new SecurityBlockerConfig())->getDefaultSecurityBlockerConfigurationSettings()->getNumberOfAttemptsOrFail();
    }

    protected function postAccessToken(
        string $identityProvider,
        string $redirectUri,
        string $code = self::CODE,
        string $codeVerifier = self::CODE_VERIFIER,
    ): Response {
        return $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI, $identityProvider),
            $this->encodeJsonApiBody(static::RESOURCE_TYPE, [
                'code' => $code,
                'codeVerifier' => $codeVerifier,
                'redirectUri' => $redirectUri,
            ]),
        );
    }

    protected function getSubjectIdUser(Response $response): ?int
    {
        $subject = json_decode((string)$this->decodeClaim($response, static::JWT_CLAIM_SUBJECT), true);

        return $subject[static::SUBJECT_KEY_ID_USER] ?? null;
    }

    protected function findUserByUsername(string $username): ?UserTransfer
    {
        $userCollectionTransfer = $this->tester->getLocator()->user()->facade()->getUserCollection(
            (new UserCriteriaTransfer())->setUserConditions((new UserConditionsTransfer())->addUsername($username)),
        );

        return $userCollectionTransfer->getUsers()->getArrayCopy()[0] ?? null;
    }

    protected function postPasswordToken(UserTransfer $userTransfer): Response
    {
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TOKEN,
            $this->encodeJsonApiBody(static::RESOURCE_TYPE_TOKENS, [
                'username' => $userTransfer->getUsernameOrFail(),
                'password' => static::PASSWORD,
            ]),
        );

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return $response;
    }

    protected function decodeClaim(Response $response, string $claim): mixed
    {
        $accessToken = $this->getResourceAttributes($response)[static::ATTRIBUTE_ACCESS_TOKEN];
        $claims = json_decode((string)base64_decode(strtr(explode('.', $accessToken)[1], '-_', '+/')), true);

        return $claims[$claim] ?? null;
    }

    /**
     * @return list<array{string, array<string, mixed>}>
     */
    protected function getAuditLogEntries(TestHandler $auditLogRecords): array
    {
        return array_map(
            static fn (array|LogRecord $logRecord): array => [$logRecord['message'], $logRecord['context']],
            $auditLogRecords->getRecords(),
        );
    }

    /**
     * @param \ArrayObject<int, array<string, mixed>> $identityProviderRequests
     */
    protected function getIdentityProviderRequest(ArrayObject $identityProviderRequests, int $index): Request
    {
        $request = $identityProviderRequests[$index]['request'];
        $this->assertInstanceOf(Request::class, $request);

        return $request;
    }
}
