<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage;

use Spryker\Yves\Kernel\AbstractBundleConfig;

class ProductCrossReferencePageConfig extends AbstractBundleConfig
{
    /**
     * @var int
     */
    protected const MAX_PART_LINES = 50;

    /**
     * @var int
     */
    protected const MAX_QUANTITY = 9999;

    /**
     * @var string
     */
    protected const PART_LINE_SEPARATOR_PATTERN = '/[;\t]/';

    /**
     * @var string
     */
    protected const EXAMPLE_PART_LIST = "VP-B50-NBR;20\nag.200.040;10\nPT 3/2-NC-18;4\nVP-EJ-20-IOL;2\nLM-SEAL-250;6\nXY-99-123;1";

    /**
     * Specification:
     * - Returns the maximum number of lines that one search reads; the page ignores further lines.
     *
     * @api
     */
    public function getMaxPartLines(): int
    {
        return static::MAX_PART_LINES;
    }

    /**
     * @api
     */
    public function getMaxQuantity(): int
    {
        return static::MAX_QUANTITY;
    }

    /**
     * Specification:
     * - Returns the pattern that separates the part number from the quantity in one line.
     * - Part numbers can contain spaces, so a space is not a separator.
     *
     * @api
     */
    public function getPartLineSeparatorPattern(): string
    {
        return static::PART_LINE_SEPARATOR_PATTERN;
    }

    /**
     * Specification:
     * - Returns the example part list that the page shows on request (demo data, fictional vendors).
     *
     * @api
     */
    public function getExamplePartList(): string
    {
        return static::EXAMPLE_PART_LIST;
    }
}
