<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\ProductCrossReference\Normalizer;

class CompetitorSkuNormalizer implements CompetitorSkuNormalizerInterface
{
    /**
     * @var string
     */
    protected const PATTERN_SEPARATORS = '/[\s\.\-_\/]+/u';

    public function normalize(string $competitorSku): string
    {
        $competitorSku = (string)preg_replace(static::PATTERN_SEPARATORS, '', $competitorSku);

        return mb_strtoupper($competitorSku);
    }
}
