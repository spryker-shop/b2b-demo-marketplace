<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Business\DataSet;

interface ProductCrossReferenceDataSetInterface
{
    /**
     * @var string
     */
    public const COLUMN_COMPETITOR_BRAND = 'competitor_brand';

    /**
     * @var string
     */
    public const COLUMN_COMPETITOR_SKU = 'competitor_sku';

    /**
     * @var string
     */
    public const COLUMN_SKU = 'sku';

    /**
     * @var string
     */
    public const COLUMN_MATCH_LEVEL = 'match_level';

    /**
     * @var string
     */
    public const COLUMN_NOTE = 'note';
}
