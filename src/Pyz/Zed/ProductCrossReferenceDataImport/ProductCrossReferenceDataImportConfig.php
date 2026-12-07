<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Spryker\Zed\DataImport\DataImportConfig;

class ProductCrossReferenceDataImportConfig extends DataImportConfig
{
    /**
     * @var string
     */
    public const IMPORT_TYPE_PRODUCT_CROSS_REFERENCE = 'product-cross-reference';

    /**
     * @var list<string>
     */
    protected const MATCH_LEVELS = ['exact', 'equivalent', 'alternative'];

    public function getProductCrossReferenceDataImporterConfiguration(): DataImporterConfigurationTransfer
    {
        return $this->buildImporterConfiguration(
            APPLICATION_ROOT_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'import' . DIRECTORY_SEPARATOR . 'schmalz' . DIRECTORY_SEPARATOR . 'product_cross_reference.csv',
            static::IMPORT_TYPE_PRODUCT_CROSS_REFERENCE,
        );
    }

    /**
     * @return list<string>
     */
    public function getMatchLevels(): array
    {
        return static::MATCH_LEVELS;
    }
}
