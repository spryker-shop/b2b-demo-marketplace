<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\Auth\StorefrontApi\Integration;

use ArrayObject;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use GuzzleHttp\Psr7\Request;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use PyzTest\Glue\Auth\AuthApiIntegrationTester;
use PyzTest\Glue\Auth\Helper\IdentityProviderStorefrontApiHelper;
use Spryker\Client\SecurityBlocker\SecurityBlockerConfig;
use Spryker\Zed\AuthRestApi\AuthRestApiDependencyProvider;
use Spryker\Zed\AuthRestApiExtension\Dependency\Plugin\PostAuthPluginInterface;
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
 * @group IdentityProviderAccessTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class IdentityProviderAccessTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE = 'identity-provider-access-tokens';

    protected const string URI = '/identity-providers/%s/access-tokens';

    protected const string CODE = 'b2f6c1d0-6a5c-4c55-9a52-1e2b3c4d5e6f.9f8e7d6c';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string ATTRIBUTE_ACCESS_TOKEN = 'accessToken';

    protected const string ATTRIBUTE_TOKEN_TYPE = 'tokenType';

    protected const string ATTRIBUTE_EXPIRES_IN = 'expiresIn';

    protected const string ATTRIBUTE_REFRESH_TOKEN = 'refreshToken';

    protected const string JWT_CLAIM_SUBJECT = 'sub';

    protected const string SUBJECT_KEY_CUSTOMER_REFERENCE = 'customer_reference';

    protected const string ANONYMOUS_CUSTOMER_UNIQUE_ID = 'f8a1b3c5-guest';

    /**
     * @uses \Spryker\Glue\AuthRestApi\AuthRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID
     */
    protected const string HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID = 'X-Anonymous-Customer-Unique-Id';

    /**
     * @uses \Spryker\Shared\PersistentCart\PersistentCartConfig::PERSISTENT_CART_ANONYMOUS_PREFIX
     */
    protected const string ANONYMOUS_CUSTOMER_REFERENCE_PREFIX = 'anonymous:';

    protected const string ERROR_DETAIL_AUTHENTICATION_FAILED = 'Failed to authenticate user.';

    protected const string ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected const string ERROR_DETAIL_REDIRECT_URI_NOT_APPROVED = 'Redirect URI is not approved for this identity provider.';

    protected const string AUDIT_LOG_ACTION_SUCCESSFUL_LOGIN = 'Successful Login';

    protected const string AUDIT_LOG_ACTION_FAILED_LOGIN = 'Failed Login';

    protected const string AUDIT_LOG_TAG_SUCCESSFUL_LOGIN = 'successful_login';

    protected const string AUDIT_LOG_TAG_FAILED_LOGIN = 'failed_login';

    protected const string AUDIT_LOG_CONTEXT_TAGS = 'tags';

    protected const string AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER = 'identity_provider';

    protected const string HEADER_PRAGMA = 'Pragma';

    protected const string CACHE_CONTROL_DIRECTIVE_NO_STORE = 'no-store';

    protected const string PRAGMA_NO_CACHE = 'no-cache';

    protected AuthApiIntegrationTester $tester;

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens')]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes]
    public function testGivenAKnownCustomerWhenPostAccessTokenThenAnAccessTokenOnlyIsIssuedForTheCustomer(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->haveSignInOf($customerTransfer);

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_TOKEN_TYPE => static::TOKEN_TYPE_BEARER]);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_ACCESS_TOKEN, static::ATTRIBUTE_EXPIRES_IN]);
        $this->assertArrayNotHasKey(static::ATTRIBUTE_REFRESH_TOKEN, $this->getResourceAttributes($response));
        $this->assertSame($customerTransfer->getCustomerReference(), $this->getSubjectCustomerReference($response));
    }

    public function testGivenASuccessfulSignInWhenPostAccessTokenThenTheResponseForbidsCachingTheToken(): void
    {
        // Arrange
        $this->haveSignInOf($this->tester->haveCustomer());

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue($response->headers->hasCacheControlDirective(static::CACHE_CONTROL_DIRECTIVE_NO_STORE));
        $this->assertSame(static::PRAGMA_NO_CACHE, $response->headers->get(static::HEADER_PRAGMA));
    }

    public function testGivenAValidAuthorizationCodeWhenPostAccessTokenThenTheCodeTheVerifierAndTheRedirectUriAreSentToTheIdentityProvider(): void
    {
        // Arrange
        $identityProviderRequests = $this->haveSignInOf($this->tester->haveCustomer());

        // Act
        $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        parse_str((string)$this->getIdentityProviderRequest($identityProviderRequests, 0)->getBody(), $tokenRequestParameters);
        $this->assertSame(static::CODE, $tokenRequestParameters['code'] ?? null);
        $this->assertSame(static::CODE_VERIFIER, $tokenRequestParameters['code_verifier'] ?? null);
        $this->assertSame(IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, $tokenRequestParameters['redirect_uri'] ?? null);
    }

    public function testGivenAGuestHeaderWhenPostAccessTokenThenThePostAuthPluginsGetTheCustomerAndTheGuestForTheCartMerge(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->haveSignInOf($customerTransfer);
        $postAuthOauthResponseTransfers = $this->havePostAuthRecording();

        // Act
        $response = $this->postAccessToken(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI,
            [static::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID => static::ANONYMOUS_CUSTOMER_UNIQUE_ID],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertCount(1, $postAuthOauthResponseTransfers);
        $this->assertSame($customerTransfer->getCustomerReference(), $postAuthOauthResponseTransfers[0]->getCustomerReference());
        $this->assertSame(
            static::ANONYMOUS_CUSTOMER_REFERENCE_PREFIX . static::ANONYMOUS_CUSTOMER_UNIQUE_ID,
            $postAuthOauthResponseTransfers[0]->getAnonymousCustomerReference(),
        );
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNAUTHORIZED, '003')]
    public function testGivenTheIdentityProviderRejectsTheCodeWhenPostAccessTokenThenItRespondsUnauthorizedWithoutTheIdentityProviderError(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_UNAUTHORIZED, '003', static::ERROR_DETAIL_AUTHENTICATION_FAILED);
        $this->assertStringNotContainsString(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER_ERROR_DESCRIPTION, (string)$response->getContent());
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_NOT_FOUND, '006')]
    public function testGivenAProviderOfTheBackendApiWhenPostAccessTokenThenItRespondsNotFoundWithoutCallingTheIdentityProvider(): void
    {
        // Arrange
        $this->tester->haveBackendApiIdentityProvider();
        $identityProviderRequests = $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::BACKEND_API_IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertJsonApiError($response, Response::HTTP_NOT_FOUND, '006', static::ERROR_DETAIL_IDENTITY_PROVIDER_NOT_FOUND);
        $this->assertCount(0, $identityProviderRequests);
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, '007')]
    public function testGivenAnUnapprovedRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntityWithoutCallingTheIdentityProvider(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $identityProviderRequests = $this->tester->haveIdentityProviderStub();

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::UNAPPROVED_REDIRECT_URI);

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
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_TOO_MANY_REQUESTS, '4401');
        $this->assertCount($numberOfAttempts, $identityProviderRequests);
    }

    public function testGivenASuccessfulSignInWhenPostAccessTokenThenTheSecurityChannelGetsASuccessfulLoginRecord(): void
    {
        // Arrange
        $this->haveSignInOf($this->tester->haveCustomer());
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame([[
            static::AUDIT_LOG_ACTION_SUCCESSFUL_LOGIN,
            [static::AUDIT_LOG_CONTEXT_TAGS => [static::AUDIT_LOG_TAG_SUCCESSFUL_LOGIN], static::AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER => IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER],
        ]], $this->getLoginAuditLogEntries($auditLogRecords));
    }

    /**
     * @return array<string, array{string, string, bool, int}>
     */
    public static function failedSignInDataProvider(): array
    {
        return [
            'code rejected' => [IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, false, Response::HTTP_UNAUTHORIZED],
            'provider not enabled' => [IdentityProviderStorefrontApiHelper::BACKEND_API_IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, true, Response::HTTP_NOT_FOUND],
            'redirect URI not approved' => [IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::UNAPPROVED_REDIRECT_URI, true, Response::HTTP_UNPROCESSABLE_ENTITY],
        ];
    }

    /**
     * @dataProvider failedSignInDataProvider
     */
    public function testGivenAFailedSignInWhenPostAccessTokenThenTheSecurityChannelGetsAFailedLoginRecordWithoutSecrets(
        string $identityProvider,
        string $redirectUri,
        bool $isCodeAccepted,
        int $expectedStatus,
    ): void {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($isCodeAccepted
            ? $this->tester->createSuccessfulIdentityProviderResponses(uniqid('external-', true), $this->tester->haveCustomer()->getEmailOrFail())
            : $this->tester->createRejectedCodeIdentityProviderResponses());
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken($identityProvider, $redirectUri);

        // Assert
        $this->assertRespondsWithStatus($response, $expectedStatus);
        $this->assertSame([[
            static::AUDIT_LOG_ACTION_FAILED_LOGIN,
            [static::AUDIT_LOG_CONTEXT_TAGS => [static::AUDIT_LOG_TAG_FAILED_LOGIN], static::AUDIT_LOG_CONTEXT_IDENTITY_PROVIDER => $identityProvider],
        ]], $this->getLoginAuditLogEntries($auditLogRecords));
    }

    public function testGivenAnInvalidRequestWhenPostAccessTokenThenNoLoginAuditRecordIsWritten(): void
    {
        // Arrange
        $auditLogRecords = $this->tester->haveSecurityAuditLogRecording();

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, [], '');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->assertSame([], $this->getLoginAuditLogEntries($auditLogRecords));
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, [], '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'code', 'Length.max')]
    public function testGivenATooLongCodeWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, [], str_repeat('a', 8193));

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    public function testGivenACodeOfTheMaximumLengthWhenPostAccessTokenThenItPassesTheValidation(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, [], str_repeat('a', 8192));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'codeVerifier', 'NotBlank')]
    public function testGivenABlankCodeVerifierWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI, [], static::CODE, '');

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
        $response = $this->postAccessToken(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI,
            [],
            static::CODE,
            $codeVerifier,
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, 'codeVerifier');
    }

    public function testGivenACodeVerifierOfTheMaximumLengthWhenPostAccessTokenThenItPassesTheValidation(): void
    {
        // Arrange
        $this->tester->haveStorefrontApiIdentityProvider();
        $this->tester->haveIdentityProviderStub($this->tester->createRejectedCodeIdentityProviderResponses());

        // Act
        $response = $this->postAccessToken(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI,
            [],
            static::CODE,
            str_repeat('a', 128),
        );

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNAUTHORIZED, '003');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'redirectUri', 'NotBlank')]
    public function testGivenABlankRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation('POST', '/identity-providers/{identityProvider}/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[\Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation('identity-provider-access-tokens', 'redirectUri', 'Length.max')]
    public function testGivenATooLongRedirectUriWhenPostAccessTokenThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->postAccessToken(
            IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER,
            sprintf('https://shop.example.com/%s', str_repeat('a', 2048)),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, 'redirectUri');
    }

    /**
     * @return \ArrayObject<int, array<string, mixed>>
     */
    protected function haveSignInOf(CustomerTransfer $customerTransfer): ArrayObject
    {
        $this->tester->haveStorefrontApiIdentityProvider();

        return $this->tester->haveIdentityProviderStub($this->tester->createSuccessfulIdentityProviderResponses(
            uniqid('external-', true),
            $customerTransfer->getEmailOrFail(),
        ));
    }

    /**
     * @return \ArrayObject<int, array<string, mixed>>
     */
    protected function haveRejectedSignIns(int $numberOfSignIns): ArrayObject
    {
        $this->tester->haveStorefrontApiIdentityProvider();
        $identityProviderRequests = $this->tester->haveIdentityProviderStub(array_merge(...array_map(
            fn (): array => $this->tester->createRejectedCodeIdentityProviderResponses(),
            range(1, $numberOfSignIns),
        )));

        for ($i = 0; $i < $numberOfSignIns; $i++) {
            $this->assertRespondsWithStatus(
                $this->postAccessToken(IdentityProviderStorefrontApiHelper::IDENTITY_PROVIDER, IdentityProviderStorefrontApiHelper::APPROVED_REDIRECT_URI),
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

    /**
     * @return \ArrayObject<int, \Generated\Shared\Transfer\OauthResponseTransfer>
     */
    protected function havePostAuthRecording(): ArrayObject
    {
        $oauthResponseTransfers = new ArrayObject();

        $this->tester->setDependency(AuthRestApiDependencyProvider::PLUGINS_POST_AUTH, [
            new class ($oauthResponseTransfers) implements PostAuthPluginInterface {
                /**
                 * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthResponseTransfer> $oauthResponseTransfers
                 */
                public function __construct(protected ArrayObject $oauthResponseTransfers)
                {
                }

                public function postAuth(OauthResponseTransfer $oauthResponseTransfer): void
                {
                    $this->oauthResponseTransfers->append(clone $oauthResponseTransfer);
                }
            },
        ]);

        return $oauthResponseTransfers;
    }

    /**
     * @param array<string, string> $headers
     */
    protected function postAccessToken(
        string $identityProvider,
        string $redirectUri,
        array $headers = [],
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
            $headers,
        );
    }

    protected function getSubjectCustomerReference(Response $response): ?string
    {
        $accessToken = $this->getResourceAttributes($response)[static::ATTRIBUTE_ACCESS_TOKEN];
        $claims = json_decode((string)base64_decode(strtr(explode('.', $accessToken)[1], '-_', '+/')), true);
        $subject = json_decode((string)($claims[static::JWT_CLAIM_SUBJECT] ?? ''), true);

        return $subject[static::SUBJECT_KEY_CUSTOMER_REFERENCE] ?? null;
    }

    /**
     * The security channel also gets records of other actions, such as a configuration change; only the login records are compared.
     *
     * @return list<array{string, array<string, mixed>}>
     */
    protected function getLoginAuditLogEntries(TestHandler $auditLogRecords): array
    {
        $loginAuditLogRecords = array_filter(
            $auditLogRecords->getRecords(),
            static fn (array|LogRecord $logRecord): bool => in_array($logRecord['message'], [static::AUDIT_LOG_ACTION_SUCCESSFUL_LOGIN, static::AUDIT_LOG_ACTION_FAILED_LOGIN], true),
        );

        return array_values(array_map(
            static fn (array|LogRecord $logRecord): array => [$logRecord['message'], $logRecord['context']],
            $loginAuditLogRecords,
        ));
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
