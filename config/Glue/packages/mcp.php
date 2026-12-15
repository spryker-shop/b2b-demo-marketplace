<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use Mcp\Schema\Enum\ProtocolVersion;
use Spryker\Glue\GlueApplication\GlueApplicationConfig;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Mcp\EventSubscriber\McpHandshakeEraRefusalSubscriber;
use Symfony\AI\McpBundle\Http\MiddlewareFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\expr;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $cacheTtlMilliseconds = 3600000;
    $protocolVersions = [ProtocolVersion::V2026_07_28->value];

    $mcpServers = [
        'storefront' => [
            'name' => 'com.spryker/storefront',
            'version' => '0.1.0',
            'description' => 'MCP server of the Spryker Storefront API.',
            'instructions' => 'MCP server of the Spryker Storefront API.',
            'protocol_versions' => $protocolVersions,
            'transports' => ['http' => true, 'stdio' => false],
            'http' => [
                'path' => '/mcp',
            ],
            'registry' => ['tools' => ['*']],
            'session' => ['store' => 'memory'],
            'cache' => [
                'methods' => [
                    'server/discover' => ['ttl_ms' => $cacheTtlMilliseconds, 'scope' => 'public'],
                    'tools/list' => ['ttl_ms' => $cacheTtlMilliseconds, 'scope' => 'private'],
                ],
            ],
        ],
    ];

    // Resolved when a service is created, not when the container is compiled: the image build does not know the hosts.
    // nginx passes the Glue host of the requested vhost as SPRYKER_API_HOST, so every Host header that reaches /mcp is that host.
    $apiBaseUrl = expr("service('mcp.glue_application_config').getGlueDomainName()");
    $mcpAllowedHosts = ['%env(default:mcp.default_glue_host:SPRYKER_API_HOST)%'];

    $container->extension('mcp', ['servers' => $mcpServers]);

    $container->parameters()->set('mcp.default_glue_host', 'localhost');

    $services = $container->services();

    $services->set('mcp.glue_application_config', GlueApplicationConfig::class);

    $services->set('mcp.storefront.middleware_factory', MiddlewareFactory::class)
        ->decorate('mcp.server.storefront.middleware_factory')
        ->args([$mcpAllowedHosts]);

    $services->set(McpHandshakeEraRefusalSubscriber::class)
        ->args([array_column(array_column($mcpServers, 'http'), 'path'), $protocolVersions])
        ->tag('kernel.event_subscriber');

    $services->set(McpServerCardBuilderInterface::class, McpServerCardBuilder::class)
        ->args([$mcpServers, $apiBaseUrl]);

    $services->set(ApiCatalogBuilderInterface::class, ApiCatalogBuilder::class)
        ->args([service(McpServerCardBuilderInterface::class), $apiBaseUrl, param('api_platform.enable_docs')]);
};
