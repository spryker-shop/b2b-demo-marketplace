<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\Helper;

use Codeception\Module;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\DependencyInjection\KnpUOAuth2ClientExtension;
use SprykerTest\ApiPlatform\Test\AbstractApiTestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

/**
 * Binds one {@see SwappableKnpuClientRegistry} as the KnpU registry service of the Glue Backend kernel for every test of
 * the suite. Under `bootOnce` + `reuseApplicationContainer` the `ContainerDelegator` and the `oauth.client_registry`
 * application service keep the first registry instance they resolve, so a test swaps what that instance answers, never
 * the instance. Without a swap, it answers from the KnpU clients that the Glue Backend kernel declares.
 */
class KnpuClientRegistryHelper extends Module
{
    /**
     * @uses \Spryker\Zed\SecurityOauthKnpu\Communication\Plugin\Application\OauthKnpuClientRegistryApplicationPlugin::KNPU_OAUTH_REGISTRY_SERVICE_ID
     */
    protected const string KNPU_OAUTH_REGISTRY_SERVICE_ID = 'knpu.oauth2.registry';

    protected const string KNPU_OAUTH_CLIENT_SERVICE_ID_PREFIX = 'knpu.oauth2.client.';

    protected const string KNPU_CONFIGURATION_KEY_CLIENTS = 'clients';

    protected const string ROUTER_SERVICE_ID = 'router';

    protected const string REQUEST_STACK_SERVICE_ID = 'request_stack';

    protected ?AbstractApiTestCase $testCase = null;

    protected ?SwappableKnpuClientRegistry $swappableKnpuClientRegistry = null;

    public function _before(TestInterface $test): void
    {
        $testCase = $test instanceof TestCaseWrapper ? $test->getTestCase() : $test;

        if (!$testCase instanceof AbstractApiTestCase) {
            return;
        }

        $this->testCase = $testCase;

        $swappableKnpuClientRegistry = $this->getSwappableKnpuClientRegistry();
        $swappableKnpuClientRegistry->setDelegate(null);

        $testCase->setService(static::KNPU_OAUTH_REGISTRY_SERVICE_ID, $swappableKnpuClientRegistry);
    }

    public function _after(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->getSwappableKnpuClientRegistry()->setDelegate(null);
        $this->testCase = null;
    }

    public function setKnpuClientRegistry(ClientRegistry $clientRegistry): void
    {
        $this->getSwappableKnpuClientRegistry()->setDelegate($clientRegistry);
    }

    /**
     * Builds the registry with the KnpU bundle's own extension, as for a project's `knpu_oauth2_client.clients` entries.
     *
     * @param array<string, array<string, mixed>> $knpuClientConfigurations Keyed by client name.
     */
    public function haveKnpuClients(array $knpuClientConfigurations): void
    {
        $this->setKnpuClientRegistry($this->createKnpuClientRegistry($knpuClientConfigurations));
    }

    /**
     * @param array<string, array<string, mixed>> $knpuClientConfigurations
     */
    protected function createKnpuClientRegistry(array $knpuClientConfigurations): ClientRegistry
    {
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->register(static::ROUTER_SERVICE_ID, UrlGenerator::class)
            ->setArguments([new Definition(RouteCollection::class), new Definition(RequestContext::class)]);
        $containerBuilder->register(static::REQUEST_STACK_SERVICE_ID, RequestStack::class);

        (new KnpUOAuth2ClientExtension())->load([[static::KNPU_CONFIGURATION_KEY_CLIENTS => $knpuClientConfigurations]], $containerBuilder);
        $containerBuilder->compile();

        $clientRegistry = $containerBuilder->get(static::KNPU_OAUTH_REGISTRY_SERVICE_ID);
        $this->assertInstanceOf(ClientRegistry::class, $clientRegistry);

        return $clientRegistry;
    }

    protected function getSwappableKnpuClientRegistry(): SwappableKnpuClientRegistry
    {
        if ($this->swappableKnpuClientRegistry === null) {
            $this->swappableKnpuClientRegistry = new SwappableKnpuClientRegistry(
                fn (): ClientRegistry => $this->createKernelClientRegistry(),
            );
        }

        return $this->swappableKnpuClientRegistry;
    }

    protected function createKernelClientRegistry(): ClientRegistry
    {
        $this->assertNotNull($this->testCase, sprintf('%s requires the test class to extend %s.', static::class, AbstractApiTestCase::class));

        $kernelContainer = $this->testCase->getTestKernel()->getContainer();

        $this->assertInstanceOf(Container::class, $kernelContainer);

        return new ClientRegistry($kernelContainer, $this->getKnpuClientServiceMap($kernelContainer));
    }

    /**
     * @return array<string, string>
     */
    protected function getKnpuClientServiceMap(Container $kernelContainer): array
    {
        $knpuClientServiceMap = [];

        foreach ($kernelContainer->getServiceIds() as $serviceId) {
            if (!str_starts_with($serviceId, static::KNPU_OAUTH_CLIENT_SERVICE_ID_PREFIX)) {
                continue;
            }

            $knpuClientServiceMap[substr($serviceId, strlen(static::KNPU_OAUTH_CLIENT_SERVICE_ID_PREFIX))] = $serviceId;
        }

        return $knpuClientServiceMap;
    }
}
