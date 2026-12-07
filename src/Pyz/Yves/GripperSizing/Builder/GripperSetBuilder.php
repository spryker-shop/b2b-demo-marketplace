<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing\Builder;

use Generated\Shared\Transfer\GripperSizingCandidateTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Generated\Shared\Transfer\GripperSizingResultTransfer;
use Generated\Shared\Transfer\GripperSizingSetItemTransfer;
use Generated\Shared\Transfer\PriceProductFilterTransfer;
use Pyz\Service\GripperSizing\GripperSizingServiceInterface;
use Pyz\Yves\GripperSizing\GripperSizingConfig;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;

class GripperSetBuilder
{
    private const string PRODUCT_MAPPING_TYPE_SKU = 'sku';

    private const string KEY_SKU = 'sku';

    private const string KEY_NAME = 'name';

    private const string KEY_URL = 'url';

    private const string KEY_ATTRIBUTES = 'attributes';

    private const string KEY_ID_PRODUCT_CONCRETE = 'id_product_concrete';

    private const string KEY_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    private const string FAMILY_GENERATOR = 'generator';

    private const string ROLE_CUP = 'cup';

    private const string ROLE_GENERATOR = 'generator';

    private const string ROLE_FILTER = 'filter';

    private const string ROLE_VALVE = 'valve';

    private const string ROLE_SWITCH = 'switch';

    public function __construct(
        private GripperSizingConfig $config,
        private GripperSizingServiceInterface $gripperSizingService,
        private ProductStorageClientInterface $productStorageClient,
        private PriceProductStorageClientInterface $priceProductStorageClient,
    ) {
    }

    public function build(GripperSizingRequestTransfer $gripperSizingRequestTransfer, string $localeName): GripperSizingResultTransfer
    {
        $gripperSizingCalculationTransfer = $this->gripperSizingService->calculateHoldingForce($gripperSizingRequestTransfer);
        $preferredCupFamily = $this->gripperSizingService->getPreferredCupFamily($gripperSizingRequestTransfer);
        $gripperSizingResultTransfer = (new GripperSizingResultTransfer())
            ->setCalculation($gripperSizingCalculationTransfer)
            ->setPreferredCupFamily($preferredCupFamily)
            ->setIsFallbackCupFamily(false)
            ->setSetTotal(0);

        $productStorageDataBySku = $this->getProductStorageDataIndexedBySku($localeName);
        $suctionCupCandidateTransfer = $this->gripperSizingService->selectSuctionCup(
            $gripperSizingCalculationTransfer,
            $this->createSuctionCupCandidates($productStorageDataBySku),
        );

        if ($suctionCupCandidateTransfer === null) {
            return $gripperSizingResultTransfer;
        }

        $requiredSuctionRate = $this->gripperSizingService->getRequiredSuctionRate($suctionCupCandidateTransfer, $gripperSizingRequestTransfer);
        $vacuumGeneratorCandidateTransfer = $this->gripperSizingService->selectVacuumGenerator(
            $requiredSuctionRate,
            $this->createVacuumGeneratorCandidates($productStorageDataBySku),
        );

        $gripperSizingResultTransfer
            ->setSuctionCup($suctionCupCandidateTransfer)
            ->setIsFallbackCupFamily($suctionCupCandidateTransfer->getFamily() !== $preferredCupFamily)
            ->setRequiredSuctionRate($requiredSuctionRate)
            ->setVacuumGenerator($vacuumGeneratorCandidateTransfer);

        return $this->addSetItems(
            $gripperSizingResultTransfer,
            $this->getSetQuantitiesBySku($suctionCupCandidateTransfer, $vacuumGeneratorCandidateTransfer, $gripperSizingRequestTransfer->getNumberOfCupsOrFail()),
            $productStorageDataBySku,
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getProductStorageDataIndexedBySku(string $localeName): array
    {
        $productStorageData = $this->productStorageClient->getBulkProductConcreteStorageDataByMapping(
            self::PRODUCT_MAPPING_TYPE_SKU,
            $this->config->getAllowedCartSkus(),
            $localeName,
        );

        $productStorageDataBySku = [];

        foreach ($productStorageData as $productConcreteStorageData) {
            $productStorageDataBySku[(string)$productConcreteStorageData[self::KEY_SKU]] = $productConcreteStorageData;
        }

        return $productStorageDataBySku;
    }

    /**
     * @param array<string, array<string, mixed>> $productStorageDataBySku
     *
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function createSuctionCupCandidates(array $productStorageDataBySku): array
    {
        $candidateTransfers = [];

        foreach ($this->config->getSuctionCupFamiliesBySku() as $sku => $family) {
            $attributes = $productStorageDataBySku[$sku][self::KEY_ATTRIBUTES] ?? [];

            if (!is_numeric($attributes[$this->config->getAttributeHoldingForce()] ?? null) || !is_numeric($attributes[$this->config->getAttributeDiameter()] ?? null)) {
                continue;
            }

            $candidateTransfers[] = $this->createCandidate($productStorageDataBySku[$sku], $family)
                ->setDiameter((float)$attributes[$this->config->getAttributeDiameter()])
                ->setMaterial((string)($attributes[$this->config->getAttributeMaterial()] ?? ''))
                ->setHoldingForce((float)$attributes[$this->config->getAttributeHoldingForce()]);
        }

        return $candidateTransfers;
    }

    /**
     * @param array<string, array<string, mixed>> $productStorageDataBySku
     *
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function createVacuumGeneratorCandidates(array $productStorageDataBySku): array
    {
        $candidateTransfers = [];

        foreach ($this->config->getVacuumGeneratorSkus() as $sku) {
            $suctionRate = $productStorageDataBySku[$sku][self::KEY_ATTRIBUTES][$this->config->getAttributeSuctionRate()] ?? null;

            if (!is_numeric($suctionRate)) {
                continue;
            }

            $candidateTransfers[] = $this->createCandidate($productStorageDataBySku[$sku], self::FAMILY_GENERATOR)
                ->setSuctionRate((float)$suctionRate);
        }

        return $candidateTransfers;
    }

    /**
     * @param array<string, mixed> $productConcreteStorageData
     */
    private function createCandidate(array $productConcreteStorageData, string $family): GripperSizingCandidateTransfer
    {
        return (new GripperSizingCandidateTransfer())
            ->setSku((string)$productConcreteStorageData[self::KEY_SKU])
            ->setFamily($family)
            ->setName((string)($productConcreteStorageData[self::KEY_NAME] ?? ''))
            ->setUrl((string)($productConcreteStorageData[self::KEY_URL] ?? ''))
            ->setIdProductConcrete((int)$productConcreteStorageData[self::KEY_ID_PRODUCT_CONCRETE])
            ->setIdProductAbstract((int)$productConcreteStorageData[self::KEY_ID_PRODUCT_ABSTRACT]);
    }

    /**
     * @return array<string, array{role: string, quantity: int}>
     */
    private function getSetQuantitiesBySku(
        GripperSizingCandidateTransfer $suctionCupCandidateTransfer,
        ?GripperSizingCandidateTransfer $vacuumGeneratorCandidateTransfer,
        int $numberOfCups,
    ): array {
        $setQuantitiesBySku = [
            $suctionCupCandidateTransfer->getSkuOrFail() => ['role' => self::ROLE_CUP, 'quantity' => $numberOfCups],
        ];

        if ($vacuumGeneratorCandidateTransfer === null) {
            return $setQuantitiesBySku;
        }

        $setQuantitiesBySku[$vacuumGeneratorCandidateTransfer->getSkuOrFail()] = ['role' => self::ROLE_GENERATOR, 'quantity' => 1];
        $setQuantitiesBySku[$this->config->getFilterSku()] = ['role' => self::ROLE_FILTER, 'quantity' => 1];

        if (in_array($vacuumGeneratorCandidateTransfer->getSku(), $this->config->getVacuumGeneratorSkusWithIntegratedValves(), true)) {
            return $setQuantitiesBySku;
        }

        $setQuantitiesBySku[$this->config->getValveSku()] = ['role' => self::ROLE_VALVE, 'quantity' => 1];
        $setQuantitiesBySku[$this->config->getVacuumSwitchSku()] = ['role' => self::ROLE_SWITCH, 'quantity' => 1];

        return $setQuantitiesBySku;
    }

    /**
     * The resolved price per line takes the volume price of the set quantity into account; a set has at most five lines.
     *
     * @param array<string, array{role: string, quantity: int}> $setQuantitiesBySku
     * @param array<string, array<string, mixed>> $productStorageDataBySku
     */
    private function addSetItems(
        GripperSizingResultTransfer $gripperSizingResultTransfer,
        array $setQuantitiesBySku,
        array $productStorageDataBySku,
    ): GripperSizingResultTransfer {
        $setTotal = 0;

        foreach ($setQuantitiesBySku as $sku => $setQuantity) {
            if (!isset($productStorageDataBySku[$sku])) {
                continue;
            }

            $productConcreteStorageData = $productStorageDataBySku[$sku];
            $currentProductPriceTransfer = $this->priceProductStorageClient->getResolvedCurrentProductPriceTransfer(
                (new PriceProductFilterTransfer())
                    ->setIdProduct((int)$productConcreteStorageData[self::KEY_ID_PRODUCT_CONCRETE])
                    ->setIdProductAbstract((int)$productConcreteStorageData[self::KEY_ID_PRODUCT_ABSTRACT])
                    ->setQuantity($setQuantity['quantity']),
            );
            $unitPrice = (int)$currentProductPriceTransfer->getPrice();
            $lineTotal = $unitPrice * $setQuantity['quantity'];
            $setTotal += $lineTotal;

            $gripperSizingResultTransfer
                ->setCurrencyIsoCode($currentProductPriceTransfer->getCurrency()?->getCode())
                ->addSetItem((new GripperSizingSetItemTransfer())
                    ->setRole($setQuantity['role'])
                    ->setSku($sku)
                    ->setName((string)($productConcreteStorageData[self::KEY_NAME] ?? $sku))
                    ->setUrl((string)($productConcreteStorageData[self::KEY_URL] ?? ''))
                    ->setQuantity($setQuantity['quantity'])
                    ->setUnitPrice($unitPrice)
                    ->setLineTotal($lineTotal));
        }

        return $gripperSizingResultTransfer->setSetTotal($setTotal);
    }
}
