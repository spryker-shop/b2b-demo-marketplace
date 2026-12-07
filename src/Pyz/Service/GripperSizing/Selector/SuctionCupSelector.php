<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing\Selector;

use Generated\Shared\Transfer\GripperSizingCalculationTransfer;
use Generated\Shared\Transfer\GripperSizingCandidateTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\GripperSizingConfig;

class SuctionCupSelector
{
    public function getPreferredCupFamily(GripperSizingRequestTransfer $gripperSizingRequestTransfer): string
    {
        if ($gripperSizingRequestTransfer->getSurface() === GripperSizingConfig::SURFACE_ROUGH) {
            return GripperSizingConfig::CUP_FAMILY_BELLOWS;
        }

        return GripperSizingConfig::CUP_FAMILY_FLAT;
    }

    /**
     * Search order: preferred family in the preferred material, preferred family in any allowed material,
     * then the other family in the same order. Inside each step the cup with the smallest sufficient holding force wins.
     *
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $suctionCupCandidateTransfers
     */
    public function select(
        GripperSizingCalculationTransfer $gripperSizingCalculationTransfer,
        array $suctionCupCandidateTransfers,
    ): ?GripperSizingCandidateTransfer {
        $gripperSizingRequestTransfer = $gripperSizingCalculationTransfer->getRequestOrFail();
        $sufficientCandidateTransfers = $this->filterSufficientCandidates(
            $suctionCupCandidateTransfers,
            $gripperSizingCalculationTransfer->getHoldingForcePerCupOrFail(),
            $gripperSizingRequestTransfer->getIsFoodContact() === true,
        );
        $preferredFamily = $this->getPreferredCupFamily($gripperSizingRequestTransfer);
        $preferredMaterial = $this->getPreferredMaterial($gripperSizingRequestTransfer);

        foreach ([$preferredFamily, $this->getOtherFamily($preferredFamily)] as $family) {
            $familyCandidateTransfers = $this->filterByFamily($sufficientCandidateTransfers, $family);
            $selectedCandidateTransfer = $this->findSmallest($this->filterByMaterial($familyCandidateTransfers, $preferredMaterial))
                ?? $this->findSmallest($familyCandidateTransfers);

            if ($selectedCandidateTransfer !== null) {
                return $selectedCandidateTransfer;
            }
        }

        return null;
    }

    /**
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $candidateTransfers
     *
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function filterSufficientCandidates(array $candidateTransfers, float $requiredHoldingForce, bool $isFoodContact): array
    {
        return array_values(array_filter(
            $candidateTransfers,
            static fn (GripperSizingCandidateTransfer $candidateTransfer): bool => $candidateTransfer->getHoldingForce() >= $requiredHoldingForce
                && (!$isFoodContact || $candidateTransfer->getMaterial() === GripperSizingConfig::MATERIAL_SILICONE),
        ));
    }

    /**
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $candidateTransfers
     *
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function filterByFamily(array $candidateTransfers, string $family): array
    {
        return array_values(array_filter(
            $candidateTransfers,
            static fn (GripperSizingCandidateTransfer $candidateTransfer): bool => $candidateTransfer->getFamily() === $family,
        ));
    }

    /**
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $candidateTransfers
     *
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function filterByMaterial(array $candidateTransfers, ?string $material): array
    {
        if ($material === null) {
            return [];
        }

        return array_values(array_filter(
            $candidateTransfers,
            static fn (GripperSizingCandidateTransfer $candidateTransfer): bool => $candidateTransfer->getMaterial() === $material,
        ));
    }

    /**
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $candidateTransfers
     */
    private function findSmallest(array $candidateTransfers): ?GripperSizingCandidateTransfer
    {
        usort(
            $candidateTransfers,
            static fn (GripperSizingCandidateTransfer $first, GripperSizingCandidateTransfer $second): int => $first->getHoldingForce() <=> $second->getHoldingForce(),
        );

        return $candidateTransfers[0] ?? null;
    }

    private function getPreferredMaterial(GripperSizingRequestTransfer $gripperSizingRequestTransfer): ?string
    {
        if ($gripperSizingRequestTransfer->getIsFoodContact() === true) {
            return GripperSizingConfig::MATERIAL_SILICONE;
        }

        if ($gripperSizingRequestTransfer->getSurface() === GripperSizingConfig::SURFACE_OILY) {
            return GripperSizingConfig::MATERIAL_POLYURETHANE;
        }

        return null;
    }

    private function getOtherFamily(string $family): string
    {
        return $family === GripperSizingConfig::CUP_FAMILY_FLAT
            ? GripperSizingConfig::CUP_FAMILY_BELLOWS
            : GripperSizingConfig::CUP_FAMILY_FLAT;
    }
}
