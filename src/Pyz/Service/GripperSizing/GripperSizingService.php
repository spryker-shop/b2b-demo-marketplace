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
use Spryker\Service\Kernel\AbstractService;

/**
 * @method \Pyz\Service\GripperSizing\GripperSizingServiceFactory getFactory()
 */
class GripperSizingService extends AbstractService implements GripperSizingServiceInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function calculateHoldingForce(GripperSizingRequestTransfer $gripperSizingRequestTransfer): GripperSizingCalculationTransfer
    {
        return $this->getFactory()->createHoldingForceCalculator()->calculate($gripperSizingRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPreferredCupFamily(GripperSizingRequestTransfer $gripperSizingRequestTransfer): string
    {
        return $this->getFactory()->createSuctionCupSelector()->getPreferredCupFamily($gripperSizingRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\GripperSizingCalculationTransfer $gripperSizingCalculationTransfer
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $suctionCupCandidateTransfers
     *
     * @return \Generated\Shared\Transfer\GripperSizingCandidateTransfer|null
     */
    public function selectSuctionCup(
        GripperSizingCalculationTransfer $gripperSizingCalculationTransfer,
        array $suctionCupCandidateTransfers,
    ): ?GripperSizingCandidateTransfer {
        return $this->getFactory()->createSuctionCupSelector()->select($gripperSizingCalculationTransfer, $suctionCupCandidateTransfers);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getRequiredSuctionRate(
        GripperSizingCandidateTransfer $suctionCupCandidateTransfer,
        GripperSizingRequestTransfer $gripperSizingRequestTransfer,
    ): float {
        return $this->getFactory()->createVacuumGeneratorSelector()->getRequiredSuctionRate($suctionCupCandidateTransfer, $gripperSizingRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param float $requiredSuctionRate
     * @param list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer> $vacuumGeneratorCandidateTransfers
     *
     * @return \Generated\Shared\Transfer\GripperSizingCandidateTransfer|null
     */
    public function selectVacuumGenerator(float $requiredSuctionRate, array $vacuumGeneratorCandidateTransfers): ?GripperSizingCandidateTransfer
    {
        return $this->getFactory()->createVacuumGeneratorSelector()->select($requiredSuctionRate, $vacuumGeneratorCandidateTransfers);
    }
}
