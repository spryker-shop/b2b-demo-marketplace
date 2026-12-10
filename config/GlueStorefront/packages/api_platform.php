<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

use ApiPlatform\Metadata\UrlGeneratorInterface;
/**
 * @see config/README.md for more information about this configuration.
 */
use Symfony\Config\ApiPlatformConfig;

return static function (ApiPlatformConfig $apiPlatform, string $env): void {
    $apiPlatform->title('Spryker Storefront API');

    $apiPlatform->defaults()->urlGenerationStrategy(UrlGeneratorInterface::ABS_URL);

    $apiPlatform->doctrine()->enabled(false);
    $apiPlatform->doctrineMongodbOdm()->enabled(false);
    $apiPlatform->mapping()->paths(['%kernel.project_dir%/src/Generated/Api/Storefront']);
    $apiPlatform->mcp()->enabled(true);

    if ($env === 'dockerdev') {
        $apiPlatform->enableSwagger(true);
        $apiPlatform->enableSwaggerUi(true);
        $apiPlatform->enableReDoc(true);
        $apiPlatform->enableEntrypoint(true);
        $apiPlatform->enableDocs(true);
        $apiPlatform->enableProfiler(true);
    }

    $apiPlatform->swagger()
        ->swaggerUiExtraConfiguration([
            'filter' => true,
            'docExpansion' => 'none',
        ])
        ->apiKeys('JWT', ['name' => 'Authorization', 'type' => 'header']);

    $apiPlatform->defaults()->paginationItemsPerPage(10);
    $apiPlatform->defaults()->filters(['spryker.api_platform.filter.property']);
    $apiPlatform->defaults()->normalizationContext(['skip_null_values' => false]);
    $apiPlatform->defaults()->denormalizationContext(['disable_type_enforcement' => true]);

    $apiPlatform->collection()
        ->existsParameterName('exists')
        ->order('ASC')
        ->orderParameterName('order')
        ->pagination()
            ->pageParameterName('page')
            ->enabledParameterName('pagination')
            ->itemsPerPageParameterName('itemsPerPage')
            ->partialParameterName('partial');

    $apiPlatform->formats('jsonapi', ['mime_types' => ['application/vnd.api+json', 'application/json']]);
    $apiPlatform->formats('jsonld', ['mime_types' => ['application/ld+json']]);
    $apiPlatform->formats('xml', ['mime_types' => ['application/xml', 'text/xml']]);
    $apiPlatform->formats('csv', ['mime_types' => ['text/csv']]);

    $apiPlatform->patchFormats('jsonapi', ['mime_types' => ['application/vnd.api+json', 'application/json']]);

    $apiPlatform->errorFormats('jsonapi', ['mime_types' => ['application/vnd.api+json', 'application/json']]);
};
