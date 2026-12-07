<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing\Calculator;

use Generated\Shared\Transfer\GripperSizingCalculationTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\GripperSizingConfig;

class HoldingForceCalculator
{
    private const string FORMULA_HORIZONTAL_VERTICAL_MOVE = 'F = m × (g + a) × S';

    private const string FORMULA_HORIZONTAL_HORIZONTAL_MOVE = 'F = m × (g + a / μ) × S';

    private const string FORMULA_VERTICAL = 'F = (m / μ) × (g + a) × S';

    public function __construct(private GripperSizingConfig $config)
    {
    }

    public function calculate(GripperSizingRequestTransfer $gripperSizingRequestTransfer): GripperSizingCalculationTransfer
    {
        $mass = $gripperSizingRequestTransfer->getMassKgOrFail();
        $acceleration = $gripperSizingRequestTransfer->getAccelerationOrFail();
        $safetyFactor = $gripperSizingRequestTransfer->getSafetyFactorOrFail();
        $frictionCoefficient = $this->getFrictionCoefficient($gripperSizingRequestTransfer->getSurfaceOrFail());
        $gravitationalAcceleration = $this->config->getGravitationalAcceleration();

        $totalHoldingForce = match ($gripperSizingRequestTransfer->getLoadCaseOrFail()) {
            GripperSizingConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE => $mass * ($gravitationalAcceleration + $acceleration / $frictionCoefficient) * $safetyFactor,
            GripperSizingConfig::LOAD_CASE_VERTICAL => ($mass / $frictionCoefficient) * ($gravitationalAcceleration + $acceleration) * $safetyFactor,
            default => $mass * ($gravitationalAcceleration + $acceleration) * $safetyFactor,
        };

        return (new GripperSizingCalculationTransfer())
            ->setRequest($gripperSizingRequestTransfer)
            ->setFrictionCoefficient($frictionCoefficient)
            ->setTotalHoldingForce(round($totalHoldingForce, 1))
            ->setHoldingForcePerCup(round($totalHoldingForce / max(1, $gripperSizingRequestTransfer->getNumberOfCupsOrFail()), 1))
            ->setFormula($this->getFormula($gripperSizingRequestTransfer->getLoadCaseOrFail()));
    }

    private function getFrictionCoefficient(string $surface): float
    {
        $frictionCoefficients = $this->config->getFrictionCoefficientsBySurface();

        return $frictionCoefficients[$surface] ?? $frictionCoefficients[GripperSizingConfig::SURFACE_DRY];
    }

    private function getFormula(string $loadCase): string
    {
        return match ($loadCase) {
            GripperSizingConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE => self::FORMULA_HORIZONTAL_HORIZONTAL_MOVE,
            GripperSizingConfig::LOAD_CASE_VERTICAL => self::FORMULA_VERTICAL,
            default => self::FORMULA_HORIZONTAL_VERTICAL_MOVE,
        };
    }
}
