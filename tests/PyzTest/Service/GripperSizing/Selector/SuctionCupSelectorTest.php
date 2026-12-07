<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Service\GripperSizing\Selector;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GripperSizingCalculationTransfer;
use Generated\Shared\Transfer\GripperSizingCandidateTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\GripperSizingConfig;
use Pyz\Service\GripperSizing\Selector\SuctionCupSelector;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Service
 * @group GripperSizing
 * @group Selector
 * @group SuctionCupSelectorTest
 * Add your own group annotations below this line
 */
class SuctionCupSelectorTest extends Unit
{
    public function testSelectReturnsSmallestSufficientCupOfPreferredFamily(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_DRY, false, 70.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertSame('FLAT-40-NBR', $selectedCandidateTransfer->getSku());
    }

    public function testSelectPrefersBellowsForRoughSurface(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_ROUGH, false, 30.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertSame('BELLOWS-30-NBR', $selectedCandidateTransfer->getSku());
    }

    public function testSelectPrefersPolyurethaneForOilySurface(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_OILY, false, 70.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertSame('FLAT-100-PU', $selectedCandidateTransfer->getSku());
    }

    public function testSelectReturnsOnlySiliconeForFoodContact(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_DRY, true, 70.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertSame('FLAT-80-SI', $selectedCandidateTransfer->getSku());
    }

    public function testSelectFallsBackToOtherFamilyWhenPreferredFamilyIsTooWeak(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_ROUGH, false, 200.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertSame(GripperSizingConfig::CUP_FAMILY_FLAT, $selectedCandidateTransfer->getFamily());
    }

    public function testSelectReturnsNullWhenNoCupIsSufficient(): void
    {
        // Arrange
        $gripperSizingCalculationTransfer = $this->createCalculation(GripperSizingConfig::SURFACE_DRY, false, 5000.0);

        // Act
        $selectedCandidateTransfer = (new SuctionCupSelector())->select($gripperSizingCalculationTransfer, $this->createCandidates());

        // Assert
        $this->assertNull($selectedCandidateTransfer);
    }

    private function createCalculation(string $surface, bool $isFoodContact, float $holdingForcePerCup): GripperSizingCalculationTransfer
    {
        return (new GripperSizingCalculationTransfer())
            ->setRequest((new GripperSizingRequestTransfer())->setSurface($surface)->setIsFoodContact($isFoodContact))
            ->setHoldingForcePerCup($holdingForcePerCup);
    }

    /**
     * @return list<\Generated\Shared\Transfer\GripperSizingCandidateTransfer>
     */
    private function createCandidates(): array
    {
        return [
            $this->createCandidate('FLAT-30-NBR', GripperSizingConfig::CUP_FAMILY_FLAT, 'NBR', 42.4),
            $this->createCandidate('FLAT-40-NBR', GripperSizingConfig::CUP_FAMILY_FLAT, 'NBR', 75.4),
            $this->createCandidate('FLAT-80-SI', GripperSizingConfig::CUP_FAMILY_FLAT, 'SI', 301.6),
            $this->createCandidate('FLAT-100-PU', GripperSizingConfig::CUP_FAMILY_FLAT, 'PU', 471.2),
            $this->createCandidate('BELLOWS-30-NBR', GripperSizingConfig::CUP_FAMILY_BELLOWS, 'NBR', 36.0),
            $this->createCandidate('BELLOWS-80-NBR', GripperSizingConfig::CUP_FAMILY_BELLOWS, 'NBR', 128.2),
        ];
    }

    private function createCandidate(string $sku, string $family, string $material, float $holdingForce): GripperSizingCandidateTransfer
    {
        return (new GripperSizingCandidateTransfer())
            ->setSku($sku)
            ->setFamily($family)
            ->setMaterial($material)
            ->setHoldingForce($holdingForce);
    }
}
