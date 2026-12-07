<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\ProductCrossReference;

use Pyz\Service\ProductCrossReference\Normalizer\CompetitorSkuNormalizer;
use Pyz\Service\ProductCrossReference\Normalizer\CompetitorSkuNormalizerInterface;
use Spryker\Service\Kernel\AbstractServiceFactory;

class ProductCrossReferenceServiceFactory extends AbstractServiceFactory
{
    public function createCompetitorSkuNormalizer(): CompetitorSkuNormalizerInterface
    {
        return new CompetitorSkuNormalizer();
    }
}
