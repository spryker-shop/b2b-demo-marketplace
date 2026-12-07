<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\ProductCrossReference;

interface ProductCrossReferenceServiceInterface
{
    /**
     * Specification:
     * - Removes white space, dots, dashes, slashes and underscores from the part number.
     * - Converts the result to upper case.
     * - Use the result to compare part numbers of other vendors, independent of their notation.
     *
     * @api
     */
    public function normalizeCompetitorSku(string $competitorSku): string;
}
