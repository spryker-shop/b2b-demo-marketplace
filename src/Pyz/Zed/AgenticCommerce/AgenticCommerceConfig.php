<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\AgenticCommerce;

use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConfig as SharedAgenticCommerceConfig;
use SprykerFeature\Zed\AgenticCommerce\AgenticCommerceConfig as SprykerAgenticCommerceConfig;

class AgenticCommerceConfig extends SprykerAgenticCommerceConfig
{
    protected const string SHOP_MERCHANT_REFERENCE = 'MER000001';

    /**
     * The scopes a self-registered assistant may ask for. The customer still allows each one on the consent page;
     * a shop in production narrows this list or names its known assistants in the scope ceiling maps.
     *
     * @var list<string>
     */
    protected const array SELF_REGISTERED_CLIENT_SCOPE_CEILING = [
        SharedAgenticCommerceConfig::SCOPE_PRINCIPAL_READ,
        SharedAgenticCommerceConfig::SCOPE_COMPANY_READ,
        SharedAgenticCommerceConfig::SCOPE_CATALOG_READ,
        SharedAgenticCommerceConfig::SCOPE_CART_READ,
        SharedAgenticCommerceConfig::SCOPE_CART_WRITE,
        SharedAgenticCommerceConfig::SCOPE_ORDER_READ,
    ];

    public function getShopMerchantReference(): ?string
    {
        return static::SHOP_MERCHANT_REFERENCE;
    }

    /**
     * @return list<string>
     */
    public function getDynamicClientRegistrationDefaultScopeCeiling(): array
    {
        return static::SELF_REGISTERED_CLIENT_SCOPE_CEILING;
    }

    /**
     * @return list<string>
     */
    public function getClientIdMetadataDocumentDefaultScopeCeiling(): array
    {
        return static::SELF_REGISTERED_CLIENT_SCOPE_CEILING;
    }
}
