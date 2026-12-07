<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Reader;

use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PriceProductFilterTransfer;
use Generated\Shared\Transfer\SspAssetWearPartCriteriaTransfer;
use Generated\Shared\Transfer\SspAssetWearPartStatusCollectionTransfer;
use Generated\Shared\Transfer\SspAssetWearPartStatusTransfer;
use Generated\Shared\Transfer\SspAssetWearPartTransfer;
use Pyz\Client\SspAssetWearPart\SspAssetWearPartClientInterface;
use Pyz\Yves\SspAssetWearPart\Calculator\WearPartDueCalculatorInterface;
use Pyz\Yves\SspAssetWearPart\Date\CurrentDateProviderInterface;
use Pyz\Yves\SspAssetWearPart\SspAssetWearPartConfig;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;

class WearPartStatusReader implements WearPartStatusReaderInterface
{
    /**
     * @var string
     */
    protected const MAPPING_TYPE_SKU = 'sku';

    /**
     * @var string
     */
    protected const KEY_ID_PRODUCT_CONCRETE = 'id_product_concrete';

    /**
     * @var string
     */
    protected const KEY_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    /**
     * @var string
     */
    protected const KEY_NAME = 'name';

    /**
     * @var string
     */
    protected const KEY_URL = 'url';

    /**
     * @var string
     */
    protected const KEY_ATTRIBUTES = 'attributes';

    public function __construct(
        protected SspAssetWearPartClientInterface $sspAssetWearPartClient,
        protected ProductStorageClientInterface $productStorageClient,
        protected PriceProductStorageClientInterface $priceProductStorageClient,
        protected LocaleClientInterface $localeClient,
        protected WearPartDueCalculatorInterface $wearPartDueCalculator,
        protected CurrentDateProviderInterface $currentDateProvider,
        protected SspAssetWearPartConfig $config,
    ) {
    }

    public function getWearPartStatusCollection(string $assetReference): SspAssetWearPartStatusCollectionTransfer
    {
        $statusCollectionTransfer = (new SspAssetWearPartStatusCollectionTransfer())
            ->setAssetReference($assetReference)
            ->setDueItemCount(0);

        if ($assetReference === '') {
            return $statusCollectionTransfer;
        }

        $sspAssetWearPartCollectionTransfer = $this->sspAssetWearPartClient->getSspAssetWearPartCollection(
            (new SspAssetWearPartCriteriaTransfer())->addAssetReference($assetReference),
        );

        $statusTransfers = [];
        foreach ($sspAssetWearPartCollectionTransfer->getSspAssetWearParts() as $sspAssetWearPartTransfer) {
            $statusTransfer = $this->createStatusTransfer($sspAssetWearPartTransfer);

            if ($statusTransfer === null) {
                continue;
            }

            $statusTransfers[] = $statusTransfer;
        }

        usort($statusTransfers, function (SspAssetWearPartStatusTransfer $first, SspAssetWearPartStatusTransfer $second): int {
            return $first->getDaysUntilDue() <=> $second->getDaysUntilDue();
        });

        $dueItemCount = 0;
        foreach ($statusTransfers as $statusTransfer) {
            $statusCollectionTransfer->addStatus($statusTransfer);

            if (!$this->isDue($statusTransfer)) {
                continue;
            }

            $dueItemCount++;
        }

        return $statusCollectionTransfer->setDueItemCount($dueItemCount);
    }

    /**
     * @return array<\Generated\Shared\Transfer\ItemTransfer>
     */
    public function getDueItems(string $assetReference): array
    {
        $itemTransfers = [];

        foreach ($this->getWearPartStatusCollection($assetReference)->getStatuses() as $statusTransfer) {
            if (!$this->isDue($statusTransfer)) {
                continue;
            }

            $itemTransfers[] = (new ItemTransfer())
                ->setSku($statusTransfer->getSku())
                ->setQuantity(max(1, (int)$statusTransfer->getQuantity()));
        }

        return $itemTransfers;
    }

    protected function createStatusTransfer(SspAssetWearPartTransfer $sspAssetWearPartTransfer): ?SspAssetWearPartStatusTransfer
    {
        $productConcreteStorageData = $this->productStorageClient->findProductConcreteStorageDataByMappingForCurrentLocale(
            static::MAPPING_TYPE_SKU,
            (string)$sspAssetWearPartTransfer->getSku(),
        );

        if ($productConcreteStorageData === null) {
            return null;
        }

        $statusTransfer = $this->wearPartDueCalculator->calculate(
            $sspAssetWearPartTransfer,
            $this->resolveWearIntervalMonths($productConcreteStorageData),
            $this->currentDateProvider->getToday(),
        );

        return $statusTransfer
            ->setName($productConcreteStorageData[static::KEY_NAME] ?? $sspAssetWearPartTransfer->getSku())
            ->setUrl($productConcreteStorageData[static::KEY_URL] ?? null)
            ->setUnitPrice($this->findUnitPrice($productConcreteStorageData));
    }

    /**
     * @param array<string, mixed> $productConcreteStorageData
     */
    protected function resolveWearIntervalMonths(array $productConcreteStorageData): int
    {
        $attributeKey = $this->config->getWearIntervalAttributeKey();
        $wearIntervalMonths = $productConcreteStorageData[static::KEY_ATTRIBUTES][$attributeKey] ?? null;

        if ($wearIntervalMonths === null && isset($productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT])) {
            $productAbstractStorageData = $this->productStorageClient->findProductAbstractStorageData(
                (int)$productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT],
                $this->localeClient->getCurrentLocale(),
            );
            $wearIntervalMonths = $productAbstractStorageData[static::KEY_ATTRIBUTES][$attributeKey] ?? null;
        }

        if (!is_numeric($wearIntervalMonths) || (int)$wearIntervalMonths < 1) {
            return $this->config->getDefaultWearIntervalMonths();
        }

        return (int)$wearIntervalMonths;
    }

    /**
     * @param array<string, mixed> $productConcreteStorageData
     */
    protected function findUnitPrice(array $productConcreteStorageData): ?int
    {
        if (!isset($productConcreteStorageData[static::KEY_ID_PRODUCT_CONCRETE], $productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT])) {
            return null;
        }

        $currentProductPriceTransfer = $this->priceProductStorageClient->getResolvedCurrentProductPriceTransfer(
            (new PriceProductFilterTransfer())
                ->setIdProduct((int)$productConcreteStorageData[static::KEY_ID_PRODUCT_CONCRETE])
                ->setIdProductAbstract((int)$productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT])
                ->setQuantity(1),
        );

        return $currentProductPriceTransfer->getPrice();
    }

    protected function isDue(SspAssetWearPartStatusTransfer $statusTransfer): bool
    {
        return in_array(
            $statusTransfer->getStatus(),
            [WearPartDueCalculatorInterface::STATUS_OVERDUE, WearPartDueCalculatorInterface::STATUS_DUE_SOON],
            true,
        );
    }
}
