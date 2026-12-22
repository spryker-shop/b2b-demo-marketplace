<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\Propel;

use Spryker\Zed\Propel\PropelConfig as SprykerPropelConfig;

class PropelConfig extends SprykerPropelConfig
{
    /**
     * Specification:
     * - If true, adds additional shared logger that will send all Propel logs to the same destination as regular logs.
     *
     * @api
     */
    public function isSharedLoggerEnabled(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<string>>
     */
    public function getWhitelistForAllowedAttributeValueChanges(): array
    {
        return [
            'spy_product_configuration_storage.schema.xml' => ['type'],
            'spy_product_page_search.schema.xml' => ['type'],
            'spy_product_review_search.schema.xml' => ['type'],
        ];
    }
}
