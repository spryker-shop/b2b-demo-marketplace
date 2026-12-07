<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ProductCrossReferenceDataImport\Business\Step;

use Orm\Zed\ProductCrossReference\Persistence\PyzProductCrossReferenceQuery;
use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Pyz\Zed\ProductCrossReferenceDataImport\Business\DataSet\ProductCrossReferenceDataSetInterface;
use Spryker\Zed\DataImport\Business\Exception\InvalidDataException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;

class ProductCrossReferenceWriterStep implements DataImportStepInterface
{
    /**
     * @var list<string>
     */
    protected const REQUIRED_COLUMNS = [
        ProductCrossReferenceDataSetInterface::COLUMN_COMPETITOR_BRAND,
        ProductCrossReferenceDataSetInterface::COLUMN_COMPETITOR_SKU,
        ProductCrossReferenceDataSetInterface::COLUMN_SKU,
        ProductCrossReferenceDataSetInterface::COLUMN_MATCH_LEVEL,
    ];

    /**
     * @param list<string> $matchLevels
     */
    public function __construct(
        protected ProductCrossReferenceServiceInterface $productCrossReferenceService,
        protected array $matchLevels,
    ) {
    }

    public function execute(DataSetInterface $dataSet): void
    {
        $this->assertDataSet($dataSet);

        $competitorSku = trim((string)$dataSet[ProductCrossReferenceDataSetInterface::COLUMN_COMPETITOR_SKU]);
        $note = trim((string)($dataSet[ProductCrossReferenceDataSetInterface::COLUMN_NOTE] ?? ''));

        $productCrossReferenceEntity = PyzProductCrossReferenceQuery::create()
            ->filterByCompetitorBrand(trim((string)$dataSet[ProductCrossReferenceDataSetInterface::COLUMN_COMPETITOR_BRAND]))
            ->filterByCompetitorSku($competitorSku)
            ->findOneOrCreate();

        $productCrossReferenceEntity
            ->setCompetitorSkuNormalized($this->productCrossReferenceService->normalizeCompetitorSku($competitorSku))
            ->setSku(trim((string)$dataSet[ProductCrossReferenceDataSetInterface::COLUMN_SKU]))
            ->setMatchLevel(trim((string)$dataSet[ProductCrossReferenceDataSetInterface::COLUMN_MATCH_LEVEL]))
            ->setNote($note !== '' ? $note : null)
            ->save();
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\InvalidDataException
     */
    protected function assertDataSet(DataSetInterface $dataSet): void
    {
        foreach (static::REQUIRED_COLUMNS as $requiredColumn) {
            if (trim((string)($dataSet[$requiredColumn] ?? '')) === '') {
                throw new InvalidDataException(sprintf('Column "%s" is required.', $requiredColumn));
            }
        }

        $matchLevel = trim((string)$dataSet[ProductCrossReferenceDataSetInterface::COLUMN_MATCH_LEVEL]);

        if (!in_array($matchLevel, $this->matchLevels, true)) {
            throw new InvalidDataException(sprintf(
                'Match level "%s" is not valid. Use one of: %s.',
                $matchLevel,
                implode(', ', $this->matchLevels),
            ));
        }
    }
}
