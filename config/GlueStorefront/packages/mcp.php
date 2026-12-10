<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use Mcp\Schema\Enum\ProtocolVersion;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\GlueStorefrontApiApplicationConfig;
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

    $configServiceExpression = sprintf("service('%s')", addslashes(GlueStorefrontApiApplicationConfig::class));
    $apiBaseUrl = expr(sprintf('%s.getStorefrontApiBaseUrl()', $configServiceExpression));

    $container->extension('mcp', ['servers' => $mcpServers]);

    $services = $container->services();

    $services->set('mcp.storefront.middleware_factory', MiddlewareFactory::class)
        ->decorate('mcp.server.storefront.middleware_factory')
        ->args([expr(sprintf('%s.getMcpAllowedHosts()', $configServiceExpression))]);

    $services->set(McpHandshakeEraRefusalSubscriber::class)
        ->args([array_column(array_column($mcpServers, 'http'), 'path'), $protocolVersions])
        ->tag('kernel.event_subscriber');

    $services->set(McpServerCardBuilderInterface::class, McpServerCardBuilder::class)
        ->args([$mcpServers, $apiBaseUrl]);

    $services->set(ApiCatalogBuilderInterface::class, ApiCatalogBuilder::class)
        ->args([service(McpServerCardBuilderInterface::class), $apiBaseUrl, param('api_platform.enable_docs')]);
};
