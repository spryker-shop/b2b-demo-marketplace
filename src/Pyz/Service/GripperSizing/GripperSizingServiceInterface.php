<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing;

use Generated\Shared\Transfer\GripperSizingCalculationTransfer;
use Generated\Shared\Transfer\GripperSizingCandidateTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;

interface GripperSizingServiceInterface
{
    /**
     * Specification:
     * - Calculates the required theoretical holding force for the load case of the request.
     * - Load case I (horizontal workpiece, vertical movement): F = m × (g + a) × S.
     * - Load case II (horizontal workpiece, horizontal movement): F = m × (g + a / μ) × S.
     * - Load case III (vertical workpiece): F = (m / μ) × (g + a) × S.
     * - Takes the friction coefficient μ from the surface of the request.
     * - Divides the total force by the number of cups.
     *
     * @api
     */
    public function calculateHoldingForce(GripperSizingRequestTransfer $gripperSizingRequestTransfer): GripperSizingCalculationTransfer;

    /**
     * Specification:
     * - Returns the bellows family for rough or porous surfaces, else the flat family.
     *
     * @api
     */
    public function getPreferredCupFamily(GripperSizingRequestTransfer $gripperSizingRequestTransfer): string;

    /**
     * Specification:
     * - Keeps only cups with a holding force that is equal to or higher than the required force per cup.
     * - Keeps only silicone cups when the request has food contact.
     * - Prefers the preferred family, and in it polyurethane for oily surfaces.
     * - Returns the cup with the smallest sufficient holding force, or null when no cup fits.
     *
     * @api
     *
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $suctionCupCandidateTransfers
     */
    public function selectSuctionCup(
        GripperSizingCalculationTransfer $gripperSizingCalculationTransfer,
        array $suctionCupCandidateTransfers,
    ): ?GripperSizingCandidateTransfer;

    /**
     * Specification:
     * - Returns the required suction rate in l/min: number of cups × suction rate per cup (by cup diameter).
     * - Multiplies the result by the porous factor for rough surfaces.
     *
     * @api
     */
    public function getRequiredSuctionRate(
        GripperSizingCandidateTransfer $suctionCupCandidateTransfer,
        GripperSizingRequestTransfer $gripperSizingRequestTransfer,
    ): float;

    /**
     * Specification:
     * - Returns the vacuum generator with the smallest suction rate that is equal to or higher than the required rate.
     * - Returns null when no generator is sufficient.
     *
     * @api
     *
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $vacuumGeneratorCandidateTransfers
     */
    public function selectVacuumGenerator(float $requiredSuctionRate, array $vacuumGeneratorCandidateTransfers): ?GripperSizingCandidateTransfer;
}
