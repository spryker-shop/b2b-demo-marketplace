<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use Mcp\Schema\Enum\ProtocolVersion;
use Pyz\Glue\GlueStorefrontApiApplication\Mcp\McpRuntimeServiceFactory;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Mcp\EventSubscriber\McpHandshakeEraRefusalSubscriber;
use Symfony\AI\McpBundle\Http\MiddlewareFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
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

    $container->extension('mcp', ['servers' => $mcpServers]);

    $services = $container->services();

    // The services below read the Glue host when they are created, so an image built without the runtime hosts still serves them.
    $services->set(McpRuntimeServiceFactory::class)
        ->args([$mcpServers]);

    $services->set('mcp.storefront.middleware_factory', MiddlewareFactory::class)
        ->decorate('mcp.server.storefront.middleware_factory')
        ->factory([service(McpRuntimeServiceFactory::class), 'createMiddlewareFactory']);

    $services->set(McpHandshakeEraRefusalSubscriber::class)
        ->args([array_column(array_column($mcpServers, 'http'), 'path'), $protocolVersions])
        ->tag('kernel.event_subscriber');

    $services->set(McpServerCardBuilderInterface::class)
        ->factory([service(McpRuntimeServiceFactory::class), 'createMcpServerCardBuilder']);

    $services->set(ApiCatalogBuilderInterface::class)
        ->factory([service(McpRuntimeServiceFactory::class), 'createApiCatalogBuilder'])
        ->args([service(McpServerCardBuilderInterface::class), param('api_platform.enable_docs')]);
};
