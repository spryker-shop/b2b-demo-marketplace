<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\ProductCrossReference\Normalizer;

interface CompetitorSkuNormalizerInterface
{
    public function normalize(string $competitorSku): string;
}
