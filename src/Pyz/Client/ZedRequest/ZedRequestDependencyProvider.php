<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ZedRequest;

use Spryker\Client\Currency\Plugin\ZedRequestMetaDataProviderPlugin;
use Spryker\Client\Locale\Plugin\ZedRequest\LocaleMetaDataProviderPlugin;
use Spryker\Client\Store\Plugin\ZedRequest\StoreMetaDataProviderPlugin;
use Spryker\Client\ZedRequest\Plugin\AcceptEncodingHeaderExpanderPlugin;
use Spryker\Client\ZedRequest\Plugin\AuthTokenHeaderExpanderPlugin;
use Spryker\Client\ZedRequest\Plugin\RequestIdHeaderExpanderPlugin;
use Spryker\Client\ZedRequest\ZedRequestDependencyProvider as SprykerZedRequestDependencyProvider;
use SprykerFeature\Client\AgenticCommerce\Plugin\ZedRequest\AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin;
use SprykerFeature\Client\AgenticCommerce\Plugin\ZedRequest\AgenticCommerceZedRequestMetaDataProviderPlugin;

class ZedRequestDependencyProvider extends SprykerZedRequestDependencyProvider
{
    /**
     * @return array<string, \Spryker\Client\ZedRequestExtension\Dependency\Plugin\MetaDataProviderPluginInterface>
     */
    protected function getMetaDataProviderPlugins(): array
    {
        return [
            'currency' => new ZedRequestMetaDataProviderPlugin(),
            'store' => new StoreMetaDataProviderPlugin(),
            'locale' => new LocaleMetaDataProviderPlugin(),
            AgenticCommerceZedRequestMetaDataProviderPlugin::META_DATA_KEY => new AgenticCommerceZedRequestMetaDataProviderPlugin(),
            AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin::META_DATA_KEY => new AgenticCommerceActingCompanyUserZedRequestMetaDataProviderPlugin(),
        ];
    }

    /**
     * @return array<\Spryker\Client\ZedRequestExtension\Dependency\Plugin\HeaderExpanderPluginInterface>
     */
    protected function getHeaderExpanderPlugins(): array
    {
        return [
            new AcceptEncodingHeaderExpanderPlugin(),
            new AuthTokenHeaderExpanderPlugin(),
            new RequestIdHeaderExpanderPlugin(),
        ];
    }
}
