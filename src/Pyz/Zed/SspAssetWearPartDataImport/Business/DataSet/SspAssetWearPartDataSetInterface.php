<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SspAssetWearPartDataImport\Business\DataSet;

interface SspAssetWearPartDataSetInterface
{
    /**
     * @var string
     */
    public const COLUMN_ASSET_REFERENCE = 'asset_reference';

    /**
     * @var string
     */
    public const COLUMN_SKU = 'sku';

    /**
     * @var string
     */
    public const COLUMN_QUANTITY = 'quantity';

    /**
     * @var string
     */
    public const COLUMN_LAST_REPLACED_AT = 'last_replaced_at';
}
