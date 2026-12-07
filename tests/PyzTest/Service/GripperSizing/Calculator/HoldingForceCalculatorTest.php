<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Service\GripperSizing\Calculator;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\Calculator\HoldingForceCalculator;
use Pyz\Service\GripperSizing\GripperSizingConfig;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Service
 * @group GripperSizing
 * @group Calculator
 * @group HoldingForceCalculatorTest
 * Add your own group annotations below this line
 */
class HoldingForceCalculatorTest extends Unit
{
    /**
     * @dataProvider loadCaseDataProvider
     */
    public function testCalculateReturnsHoldingForceForLoadCase(
        string $loadCase,
        string $surface,
        float $expectedTotalHoldingForce,
        float $expectedHoldingForcePerCup,
    ): void {
        // Arrange
        $holdingForceCalculator = new HoldingForceCalculator(new GripperSizingConfig());
        $gripperSizingRequestTransfer = (new GripperSizingRequestTransfer())
            ->setMassKg(10.0)
            ->setAcceleration(5.0)
            ->setSafetyFactor(2.0)
            ->setNumberOfCups(4)
            ->setLoadCase($loadCase)
            ->setSurface($surface);

        // Act
        $gripperSizingCalculationTransfer = $holdingForceCalculator->calculate($gripperSizingRequestTransfer);

        // Assert
        $this->assertEqualsWithDelta($expectedTotalHoldingForce, $gripperSizingCalculationTransfer->getTotalHoldingForce(), 0.05);
        $this->assertEqualsWithDelta($expectedHoldingForcePerCup, $gripperSizingCalculationTransfer->getHoldingForcePerCup(), 0.1);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: float, 3: float}>
     */
    public function loadCaseDataProvider(): array
    {
        return [
            'load case I: m (g + a) S = 10 × 14.81 × 2' => [GripperSizingConfig::LOAD_CASE_HORIZONTAL_VERTICAL_MOVE, GripperSizingConfig::SURFACE_DRY, 296.2, 74.05],
            'load case II: m (g + a / μ) S = 10 × (9.81 + 5 / 0.5) × 2' => [GripperSizingConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE, GripperSizingConfig::SURFACE_DRY, 396.2, 99.05],
            'load case III: (m / μ) (g + a) S = 10 / 0.1 × 14.81 × 2' => [GripperSizingConfig::LOAD_CASE_VERTICAL, GripperSizingConfig::SURFACE_OILY, 2962.0, 740.5],
        ];
    }
}
