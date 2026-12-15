<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace Pyz\Glue\GlueStorefrontApiApplication\Mcp;

use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\ApiCatalogBuilderInterface;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilder;
use Spryker\Glue\GlueStorefrontApiApplication\Discovery\McpServerCardBuilderInterface;
use Spryker\Shared\Config\Config;
use Spryker\Shared\GlueApplication\GlueApplicationConstants;
use Symfony\AI\McpBundle\Http\MiddlewareFactory;

/**
 * Builds the MCP services that depend on the Glue host when the container creates them, not when it is compiled.
 */
class McpRuntimeServiceFactory
{
    /**
     * @param array<string, array<string, mixed>> $mcpServers
     */
    public function __construct(protected array $mcpServers)
    {
    }

    public function createMiddlewareFactory(): MiddlewareFactory
    {
        return new MiddlewareFactory($this->getAllowedHosts());
    }

    public function createMcpServerCardBuilder(): McpServerCardBuilderInterface
    {
        return new McpServerCardBuilder($this->mcpServers, $this->getApiBaseUrl());
    }

    public function createApiCatalogBuilder(
        McpServerCardBuilderInterface $mcpServerCardBuilder,
        bool $isApiDocumentationEnabled,
    ): ApiCatalogBuilderInterface {
        return new ApiCatalogBuilder($mcpServerCardBuilder, $this->getApiBaseUrl(), $isApiDocumentationEnabled);
    }

    protected function getApiBaseUrl(): string
    {
        return rtrim((string)Config::get(GlueApplicationConstants::GLUE_APPLICATION_DOMAIN, ''), '/');
    }

    /**
     * The public host of the Glue application domain and the internal Glue host, which a proxy in front of Glue forwards.
     *
     * @return list<string>
     */
    protected function getAllowedHosts(): array
    {
        $hosts = [
            (string)parse_url($this->getApiBaseUrl(), PHP_URL_HOST),
            (string)getenv('SPRYKER_API_HOST'),
        ];

        return array_values(array_unique(array_filter($hosts)));
    }
}
