<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\Helper;

use ArrayObject;
use Codeception\Module;
use Codeception\Stub;
use Codeception\TestInterface;
use Generated\Shared\Transfer\AuditLoggerConfigCriteriaTransfer;
use Generated\Shared\Transfer\ConfigurationValueCollectionRequestTransfer;
use Generated\Shared\Transfer\ConfigurationValueTransfer;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\OAuth2Client;
use League\OAuth2\Client\Provider\GenericProvider;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use ReflectionProperty;
use Spryker\Shared\Configuration\ConfigurationConstants;
use Spryker\Shared\Configuration\Reader\AbstractConfigurationValueResolver;
use Spryker\Shared\Log\AuditLoggerFactory;
use Spryker\Shared\Store\StoreConstants;
use Spryker\Zed\Configuration\Business\Cache\ConfigurationCacheManager;
use Spryker\Zed\Configuration\Business\ConfigurationFacadeInterface;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Enables identity providers through the Configuration module and answers the identity provider calls from a queue of
 * HTTP responses, so a lane runs the real Zed flow and stubs only the identity provider.
 */
abstract class AbstractIdentityProviderApiHelper extends Module
{
    use LocatorHelperTrait;

    public const string LINK_TEXT = 'Sign in with the test identity provider';

    public const string IDENTITY_PROVIDER_CLIENT_ID = 'spryker-api';

    public const string IDENTITY_PROVIDER_AUTHORIZATION_URL = 'https://idp.example.com/realms/spryker/protocol/openid-connect/auth';

    public const string IDENTITY_PROVIDER_SCOPE = 'openid email';

    public const string IDENTITY_PROVIDER_ERROR_DESCRIPTION = 'Code not valid';

    protected const string IDENTITY_PROVIDER_TOKEN_URL = 'https://idp.example.com/realms/spryker/protocol/openid-connect/token';

    protected const string IDENTITY_PROVIDER_USERINFO_URL = 'https://idp.example.com/realms/spryker/protocol/openid-connect/userinfo';

    protected const string PROVIDER_KEY_CLIENT_NAME = 'client_name';

    protected const string PROVIDER_KEY_LINK_TEXT = 'link_text';

    protected const string PROVIDER_KEY_STATE_PREFIX = 'state_prefix';

    protected const string PROVIDER_KEY_SCOPES = 'scopes';

    protected const string PROVIDER_KEY_REDIRECT_URIS = 'redirect_uris';

    protected const string CLAIM_SUBJECT = 'sub';

    protected const string CLAIM_EMAIL = 'email';

    /**
     * @uses \Spryker\Shared\Log\LogConfig::AUDIT_LOGGER_CHANNEL_NAME_SECURITY
     */
    protected const string AUDIT_LOGGER_CHANNEL_NAME_SECURITY = 'security';

    protected static bool $areConfigurationSchemasSynchronized = false;

    protected ?MonologLogger $securityAuditLogger = null;

    /**
     * @var list<\Monolog\Handler\HandlerInterface>
     */
    protected array $securityAuditLoggerHandlers = [];

    public function _before(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->resetConfigurationValueCaches();
    }

    public function _after(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->resetConfigurationValueCaches();

        if ($this->securityAuditLogger === null) {
            return;
        }

        $this->securityAuditLogger->setHandlers($this->securityAuditLoggerHandlers);
        $this->securityAuditLogger = null;
    }

    /**
     * The audit logger keeps one Monolog logger per channel for the process, so the Glue kernel writes to the
     * same logger instance; the test handler sees every record of the test and is removed afterwards.
     */
    public function haveSecurityAuditLogRecording(): TestHandler
    {
        $securityAuditLogger = AuditLoggerFactory::getInstance(
            (new AuditLoggerConfigCriteriaTransfer())->setChannelName(static::AUDIT_LOGGER_CHANNEL_NAME_SECURITY),
        );
        $this->assertInstanceOf(MonologLogger::class, $securityAuditLogger);

        $this->securityAuditLogger = $securityAuditLogger;
        $this->securityAuditLoggerHandlers = $securityAuditLogger->getHandlers();

        $testHandler = new TestHandler();
        $securityAuditLogger->pushHandler($testHandler);

        return $testHandler;
    }

    /**
     * @return list<\GuzzleHttp\Psr7\Response>
     */
    public function createSuccessfulIdentityProviderResponses(string $externalId, ?string $email): array
    {
        $resourceOwnerClaims = [static::CLAIM_SUBJECT => $externalId];

        if ($email !== null) {
            $resourceOwnerClaims[static::CLAIM_EMAIL] = $email;
        }

        return [
            new Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
                'access_token' => 'identity-provider-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 300,
            ])),
            new Response(200, ['Content-Type' => 'application/json'], (string)json_encode($resourceOwnerClaims)),
        ];
    }

    /**
     * @return list<\GuzzleHttp\Psr7\Response>
     */
    public function createRejectedCodeIdentityProviderResponses(): array
    {
        return [
            new Response(400, ['Content-Type' => 'application/json'], (string)json_encode([
                'error' => 'invalid_grant',
                'error_description' => static::IDENTITY_PROVIDER_ERROR_DESCRIPTION,
            ])),
        ];
    }

    /**
     * Gives the API a KnpU registry whose clients answer from `$identityProviderResponses`;
     * the returned list receives every HTTP request sent to the identity provider.
     *
     * @param array<\Psr\Http\Message\ResponseInterface|\Throwable> $identityProviderResponses
     * @param list<string>|null $enabledClientKeys Defaults to the provider of this API and the provider of the other API.
     *
     * @return \ArrayObject<int, array<string, mixed>>
     */
    public function haveIdentityProviderStub(array $identityProviderResponses = [], ?array $enabledClientKeys = null): ArrayObject
    {
        $identityProviderRequests = new ArrayObject();
        $handlerStack = HandlerStack::create(new MockHandler($identityProviderResponses));
        $handlerStack->push(Middleware::history($identityProviderRequests));

        $oauthProvider = new GenericProvider([
            'clientId' => static::IDENTITY_PROVIDER_CLIENT_ID,
            'clientSecret' => 'identity-provider-secret',
            'redirectUri' => 'http://localhost',
            'urlAuthorize' => static::IDENTITY_PROVIDER_AUTHORIZATION_URL,
            'urlAccessToken' => static::IDENTITY_PROVIDER_TOKEN_URL,
            'urlResourceOwnerDetails' => static::IDENTITY_PROVIDER_USERINFO_URL,
            'responseResourceOwnerId' => static::CLAIM_SUBJECT,
            'scopeSeparator' => ' ',
        ], ['httpClient' => new Client(['handler' => $handlerStack])]);

        $this->setKnpuClientRegistry(Stub::makeEmpty(ClientRegistry::class, [
            'getEnabledClientKeys' => $enabledClientKeys ?? $this->getDefaultEnabledClientKeys(),
            'getClient' => new OAuth2Client($oauthProvider, new RequestStack()),
        ]));

        return $identityProviderRequests;
    }

    /**
     * @return list<string>
     */
    abstract protected function getDefaultEnabledClientKeys(): array;

    abstract protected function setKnpuClientRegistry(ClientRegistry $clientRegistry): void;

    /**
     * @param list<string> $redirectUris
     *
     * @return array<string, mixed>
     */
    protected function createProvider(string $clientName, string $statePrefix, array $redirectUris): array
    {
        return [
            static::PROVIDER_KEY_CLIENT_NAME => $clientName,
            static::PROVIDER_KEY_LINK_TEXT => static::LINK_TEXT,
            static::PROVIDER_KEY_STATE_PREFIX => $statePrefix,
            static::PROVIDER_KEY_SCOPES => explode(' ', static::IDENTITY_PROVIDER_SCOPE),
            static::PROVIDER_KEY_REDIRECT_URIS => $redirectUris,
        ];
    }

    /**
     * @param list<array<string, mixed>> $providers
     * @param list<string> $storeNames Also gets the value, so a value of these stores already in the database does not win over it.
     */
    protected function saveProviders(string $configurationKey, array $providers, array $storeNames = []): void
    {
        $this->synchronizeConfigurationSchemas();

        $value = (string)json_encode($providers);
        $configurationValueCollectionRequestTransfer = (new ConfigurationValueCollectionRequestTransfer())->addConfigurationValue(
            (new ConfigurationValueTransfer())
                ->setSettingKey($configurationKey)
                ->setScope(ConfigurationConstants::SCOPE_GLOBAL)
                ->setValue($value),
        );

        foreach ($storeNames as $storeName) {
            $configurationValueCollectionRequestTransfer->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey($configurationKey)
                    ->setScope(StoreConstants::SCOPE_STORE)
                    ->setScopeIdentifier($storeName)
                    ->setValue($value),
            );
        }

        $configurationValueCollectionResponseTransfer = $this->getConfigurationFacade()->saveConfigurationValues($configurationValueCollectionRequestTransfer);

        $this->assertTrue(
            (bool)$configurationValueCollectionResponseTransfer->getIsSuccess(),
            sprintf('Could not store "%s": %s', $configurationKey, json_encode($configurationValueCollectionResponseTransfer->getErrors()->getArrayCopy())),
        );

        $this->resetConfigurationValueCaches();
    }

    protected function synchronizeConfigurationSchemas(): void
    {
        if (static::$areConfigurationSchemasSynchronized) {
            return;
        }

        $configurationSyncResponseTransfer = $this->getConfigurationFacade()->syncConfigurationSchemas();

        $this->assertTrue(
            $configurationSyncResponseTransfer->getIsSuccess() && $configurationSyncResponseTransfer->getProcessedCount() > 0,
            sprintf('Could not synchronize the configuration schemas: %s', implode(', ', (array)$configurationSyncResponseTransfer->getErrorMessages())),
        );

        static::$areConfigurationSchemasSynchronized = true;
    }

    /**
     * The resolver caches the settings map and every resolved value statically, and the Zed reader keeps a scope cache,
     * so a value written after a read, or by a test whose transaction has rolled back, is otherwise stale.
     */
    protected function resetConfigurationValueCaches(): void
    {
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'settingCache'))->setValue(null, null);
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'resolvedValueCache'))->setValue(null, []);
        (new ConfigurationCacheManager())->clearAll();
    }

    protected function getConfigurationFacade(): ConfigurationFacadeInterface
    {
        return $this->getLocator()->configuration()->facade();
    }
}
