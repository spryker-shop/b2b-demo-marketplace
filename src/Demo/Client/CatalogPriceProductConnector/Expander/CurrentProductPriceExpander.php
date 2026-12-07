<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Demo\Client\CatalogPriceProductConnector\Expander;

use Generated\Shared\Transfer\CurrentProductPriceTransfer;
use Spryker\Client\CatalogPriceProductConnector\Expander\CurrentProductPriceExpander as SprykerCurrentProductPriceExpander;

class CurrentProductPriceExpander extends SprykerCurrentProductPriceExpander
{
    protected const string KEY_GROSS_MARGIN = 'grossMargin';

    /**
     * @param array<string, mixed> $product
     *
     * @return array<string, mixed>
     */
    protected function setCurrentProductPrice(array $product, CurrentProductPriceTransfer $currentProductPriceTransfer): array
    {
        $product = parent::setCurrentProductPrice($product, $currentProductPriceTransfer);
        $product[static::KEY_GROSS_MARGIN] = $currentProductPriceTransfer->getGrossMargin();

        return $product;
    }
}
