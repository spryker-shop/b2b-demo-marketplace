<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing;

use Spryker\Service\Kernel\AbstractBundleConfig;

class GripperSizingConfig extends AbstractBundleConfig
{
    public const string LOAD_CASE_HORIZONTAL_VERTICAL_MOVE = 'horizontal-vertical-move';

    public const string LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE = 'horizontal-horizontal-move';

    public const string LOAD_CASE_VERTICAL = 'vertical';

    public const string SURFACE_DRY = 'dry';

    public const string SURFACE_WET = 'wet';

    public const string SURFACE_OILY = 'oily';

    public const string SURFACE_ROUGH = 'rough';

    public const string CUP_FAMILY_FLAT = 'flat';

    public const string CUP_FAMILY_BELLOWS = 'bellows';

    public const string MATERIAL_SILICONE = 'SI';

    public const string MATERIAL_POLYURETHANE = 'PU';

    private const float GRAVITATIONAL_ACCELERATION = 9.81;

    private const float POROUS_SUCTION_RATE_FACTOR = 3.0;

    public function getGravitationalAcceleration(): float
    {
        return self::GRAVITATIONAL_ACCELERATION;
    }

    /**
     * @return array<string, float>
     */
    public function getFrictionCoefficientsBySurface(): array
    {
        return [
            static::SURFACE_DRY => 0.5,
            static::SURFACE_WET => 0.2,
            static::SURFACE_OILY => 0.1,
            static::SURFACE_ROUGH => 0.6,
        ];
    }

    /**
     * Suction rate per cup in l/min, by the maximum cup diameter in mm. The last entry covers all larger cups.
     *
     * @return array<int, float>
     */
    public function getSuctionRatePerCupByMaximumDiameter(): array
    {
        return [
            30 => 5.0,
            50 => 10.0,
            80 => 20.0,
            PHP_INT_MAX => 30.0,
        ];
    }

    public function getPorousSuctionRateFactor(): float
    {
        return self::POROUS_SUCTION_RATE_FACTOR;
    }
}
