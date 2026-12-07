<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing\Selector;

use Generated\Shared\Transfer\GripperSizingCandidateTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\GripperSizingConfig;

class VacuumGeneratorSelector
{
    public function __construct(private GripperSizingConfig $config)
    {
    }

    public function getRequiredSuctionRate(
        GripperSizingCandidateTransfer $suctionCupCandidateTransfer,
        GripperSizingRequestTransfer $gripperSizingRequestTransfer,
    ): float {
        $suctionRatePerCup = $this->getSuctionRatePerCup($suctionCupCandidateTransfer->getDiameterOrFail());

        if ($gripperSizingRequestTransfer->getSurface() === GripperSizingConfig::SURFACE_ROUGH) {
            $suctionRatePerCup *= $this->config->getPorousSuctionRateFactor();
        }

        return $suctionRatePerCup * $gripperSizingRequestTransfer->getNumberOfCupsOrFail();
    }

    /**
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $vacuumGeneratorCandidateTransfers
     */
    public function select(float $requiredSuctionRate, array $vacuumGeneratorCandidateTransfers): ?GripperSizingCandidateTransfer
    {
        $sufficientCandidateTransfers = array_values(array_filter(
            $vacuumGeneratorCandidateTransfers,
            static fn (GripperSizingCandidateTransfer $candidateTransfer): bool => $candidateTransfer->getSuctionRate() >= $requiredSuctionRate,
        ));

        usort(
            $sufficientCandidateTransfers,
            static fn (GripperSizingCandidateTransfer $first, GripperSizingCandidateTransfer $second): int => $first->getSuctionRate() <=> $second->getSuctionRate(),
        );

        return $sufficientCandidateTransfers[0] ?? null;
    }

    private function getSuctionRatePerCup(float $diameter): float
    {
        foreach ($this->config->getSuctionRatePerCupByMaximumDiameter() as $maximumDiameter => $suctionRate) {
            if ($diameter <= $maximumDiameter) {
                return $suctionRate;
            }
        }

        return 0.0;
    }
}
