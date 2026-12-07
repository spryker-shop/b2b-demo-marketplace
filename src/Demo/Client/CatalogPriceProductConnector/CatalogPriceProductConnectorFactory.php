<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Demo\Client\CatalogPriceProductConnector;

use Demo\Client\CatalogPriceProductConnector\Expander\CurrentProductPriceExpander;
use Spryker\Client\CatalogPriceProductConnector\CatalogPriceProductConnectorFactory as SprykerCatalogPriceProductConnectorFactory;
use Spryker\Client\CatalogPriceProductConnector\Expander\CurrentProductPriceExpanderInterface;

class CatalogPriceProductConnectorFactory extends SprykerCatalogPriceProductConnectorFactory
{
    public function createCurrentProductPriceExpander(): CurrentProductPriceExpanderInterface
    {
        return new CurrentProductPriceExpander(
            $this->getPriceProductClient(),
            $this->getPriceProductStorageClient(),
        );
    }
}
