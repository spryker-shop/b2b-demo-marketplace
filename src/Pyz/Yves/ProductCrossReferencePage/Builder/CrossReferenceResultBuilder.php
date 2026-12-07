<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Builder;

use Generated\Shared\Transfer\CrossReferencePartLineTransfer;
use Generated\Shared\Transfer\CrossReferenceResultItemTransfer;
use Generated\Shared\Transfer\CrossReferenceResultTransfer;
use Generated\Shared\Transfer\PriceProductFilterTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceCriteriaTransfer;
use Generated\Shared\Transfer\ProductCrossReferenceTransfer;
use Pyz\Client\ProductCrossReference\ProductCrossReferenceClientInterface;
use Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;

class CrossReferenceResultBuilder implements CrossReferenceResultBuilderInterface
{
    /**
     * @var string
     */
    protected const PRODUCT_MAPPING_TYPE_SKU = 'sku';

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

    public function __construct(
        protected ProductCrossReferenceClientInterface $productCrossReferenceClient,
        protected ProductCrossReferenceServiceInterface $productCrossReferenceService,
        protected ProductStorageClientInterface $productStorageClient,
        protected PriceProductStorageClientInterface $priceProductStorageClient,
    ) {
    }

    /**
     * @param list<\Generated\Shared\Transfer\CrossReferencePartLineTransfer> $crossReferencePartLineTransfers
     */
    public function build(array $crossReferencePartLineTransfers): CrossReferenceResultTransfer
    {
        $crossReferenceResultTransfer = new CrossReferenceResultTransfer();

        if ($crossReferencePartLineTransfers === []) {
            return $crossReferenceResultTransfer;
        }

        $productCrossReferenceTransfersByNormalizedSku = $this->getProductCrossReferencesIndexedByNormalizedSku(
            $crossReferencePartLineTransfers,
        );

        foreach ($crossReferencePartLineTransfers as $crossReferencePartLineTransfer) {
            $normalizedSku = $this->productCrossReferenceService->normalizeCompetitorSku(
                (string)$crossReferencePartLineTransfer->getInput(),
            );

            if (!isset($productCrossReferenceTransfersByNormalizedSku[$normalizedSku])) {
                $crossReferenceResultTransfer->addUnmatchedInput((string)$crossReferencePartLineTransfer->getInput());

                continue;
            }

            foreach ($productCrossReferenceTransfersByNormalizedSku[$normalizedSku] as $productCrossReferenceTransfer) {
                $crossReferenceResultTransfer->addItem(
                    $this->createResultItem($crossReferencePartLineTransfer, $productCrossReferenceTransfer),
                );
            }
        }

        return $crossReferenceResultTransfer;
    }

    /**
     * @param list<\Generated\Shared\Transfer\CrossReferencePartLineTransfer> $crossReferencePartLineTransfers
     *
     * @return array<string, list<\Generated\Shared\Transfer\ProductCrossReferenceTransfer>>
     */
    protected function getProductCrossReferencesIndexedByNormalizedSku(array $crossReferencePartLineTransfers): array
    {
        $productCrossReferenceCriteriaTransfer = new ProductCrossReferenceCriteriaTransfer();

        foreach ($crossReferencePartLineTransfers as $crossReferencePartLineTransfer) {
            $productCrossReferenceCriteriaTransfer->addCompetitorSku((string)$crossReferencePartLineTransfer->getInput());
        }

        $productCrossReferenceCollectionTransfer = $this->productCrossReferenceClient
            ->getProductCrossReferenceCollection($productCrossReferenceCriteriaTransfer);

        $indexedProductCrossReferenceTransfers = [];

        foreach ($productCrossReferenceCollectionTransfer->getProductCrossReferences() as $productCrossReferenceTransfer) {
            $indexedProductCrossReferenceTransfers[(string)$productCrossReferenceTransfer->getCompetitorSkuNormalized()][] = $productCrossReferenceTransfer;
        }

        return $indexedProductCrossReferenceTransfers;
    }

    protected function createResultItem(
        CrossReferencePartLineTransfer $crossReferencePartLineTransfer,
        ProductCrossReferenceTransfer $productCrossReferenceTransfer,
    ): CrossReferenceResultItemTransfer {
        $crossReferenceResultItemTransfer = (new CrossReferenceResultItemTransfer())
            ->setInput($crossReferencePartLineTransfer->getInput())
            ->setQuantity($crossReferencePartLineTransfer->getQuantity())
            ->setCompetitorBrand($productCrossReferenceTransfer->getCompetitorBrand())
            ->setSku($productCrossReferenceTransfer->getSku())
            ->setMatchLevel($productCrossReferenceTransfer->getMatchLevel())
            ->setNote($productCrossReferenceTransfer->getNote())
            ->setIsAvailableInShop(false);

        $productConcreteStorageData = $this->productStorageClient->findProductConcreteStorageDataByMappingForCurrentLocale(
            static::PRODUCT_MAPPING_TYPE_SKU,
            (string)$productCrossReferenceTransfer->getSku(),
        );

        if (!$productConcreteStorageData) {
            return $crossReferenceResultItemTransfer;
        }

        $crossReferenceResultItemTransfer
            ->setIsAvailableInShop(true)
            ->setProductName($productConcreteStorageData[static::KEY_NAME] ?? null)
            ->setProductUrl($productConcreteStorageData[static::KEY_URL] ?? null);

        return $this->expandWithPrice($crossReferenceResultItemTransfer, $productConcreteStorageData);
    }

    /**
     * @param array<string, mixed> $productConcreteStorageData
     */
    protected function expandWithPrice(
        CrossReferenceResultItemTransfer $crossReferenceResultItemTransfer,
        array $productConcreteStorageData,
    ): CrossReferenceResultItemTransfer {
        if (!isset($productConcreteStorageData[static::KEY_ID_PRODUCT_CONCRETE], $productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT])) {
            return $crossReferenceResultItemTransfer;
        }

        $priceProductFilterTransfer = (new PriceProductFilterTransfer())
            ->setIdProduct((int)$productConcreteStorageData[static::KEY_ID_PRODUCT_CONCRETE])
            ->setIdProductAbstract((int)$productConcreteStorageData[static::KEY_ID_PRODUCT_ABSTRACT])
            ->setQuantity($crossReferenceResultItemTransfer->getQuantity());

        $currentProductPriceTransfer = $this->priceProductStorageClient->getResolvedCurrentProductPriceTransfer($priceProductFilterTransfer);

        return $crossReferenceResultItemTransfer
            ->setPrice($currentProductPriceTransfer->getPrice())
            ->setCurrencyIsoCode($currentProductPriceTransfer->getCurrency()?->getCode());
    }
}
