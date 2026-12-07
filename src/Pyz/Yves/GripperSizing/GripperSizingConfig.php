<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing;

use Pyz\Service\GripperSizing\GripperSizingConfig as GripperSizingServiceConfig;
use Spryker\Yves\Kernel\AbstractBundleConfig;

class GripperSizingConfig extends AbstractBundleConfig
{
    private const string FILTER_SKU = '90.04.01.50014';

    private const string VALVE_SKU = '90.04.01.50032';

    private const string VACUUM_SWITCH_SKU = '90.04.01.50101';

    private const string ATTRIBUTE_DIAMETER = 'diameter_mm';

    private const string ATTRIBUTE_MATERIAL = 'material';

    private const string ATTRIBUTE_HOLDING_FORCE = 'holding_force_n';

    private const string ATTRIBUTE_SUCTION_RATE = 'suction_rate_l_min';

    private const int MAX_CART_QUANTITY = 99;

    /**
     * Round suction cups only: the selection uses the diameter for the suction-rate estimate.
     *
     * @return array<string, string> Keys are concrete SKUs, values are cup families.
     */
    public function getSuctionCupFamiliesBySku(): array
    {
        return [
            '90.01.01.10020' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.01.10030' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.01.10040' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.01.10060' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.01.10080' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.01.10100' => GripperSizingServiceConfig::CUP_FAMILY_FLAT,
            '90.01.02.20020' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
            '90.01.02.20030' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
            '90.01.02.20040' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
            '90.01.02.20050' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
            '90.01.02.20060' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
            '90.01.02.20080' => GripperSizingServiceConfig::CUP_FAMILY_BELLOWS,
        ];
    }

    /**
     * @return list<string>
     */
    public function getVacuumGeneratorSkus(): array
    {
        return ['90.02.01.30005', '90.02.01.30010', '90.02.01.30015', '90.02.01.30020', '90.02.01.30300'];
    }

    /**
     * Generators with integrated valves and vacuum switch: the set needs no separate valve and switch.
     *
     * @return list<string>
     */
    public function getVacuumGeneratorSkusWithIntegratedValves(): array
    {
        return ['90.02.01.30020'];
    }

    public function getFilterSku(): string
    {
        return self::FILTER_SKU;
    }

    public function getValveSku(): string
    {
        return self::VALVE_SKU;
    }

    public function getVacuumSwitchSku(): string
    {
        return self::VACUUM_SWITCH_SKU;
    }

    /**
     * @return list<string>
     */
    public function getAllowedCartSkus(): array
    {
        return array_merge(
            array_keys($this->getSuctionCupFamiliesBySku()),
            $this->getVacuumGeneratorSkus(),
            [self::FILTER_SKU, self::VALVE_SKU, self::VACUUM_SWITCH_SKU],
        );
    }

    public function getAttributeDiameter(): string
    {
        return self::ATTRIBUTE_DIAMETER;
    }

    public function getAttributeMaterial(): string
    {
        return self::ATTRIBUTE_MATERIAL;
    }

    public function getAttributeHoldingForce(): string
    {
        return self::ATTRIBUTE_HOLDING_FORCE;
    }

    public function getAttributeSuctionRate(): string
    {
        return self::ATTRIBUTE_SUCTION_RATE;
    }

    public function getMaxCartQuantity(): int
    {
        return self::MAX_CART_QUANTITY;
    }

    /**
     * @return array<string, string> Keys are language codes.
     */
    public function getAreaGripperCategoryUrls(): array
    {
        return [
            'en' => '/en/vacuum-grippers-&-end-effectors',
            'de' => '/de/vakuum-greifsysteme-&-endeffektoren',
        ];
    }

    /**
     * @return array<string, float|int|string|bool>
     */
    public function getDefaultRequestValues(): array
    {
        return [
            'massKg' => 12.0,
            'loadCase' => GripperSizingServiceConfig::LOAD_CASE_HORIZONTAL_VERTICAL_MOVE,
            'surface' => GripperSizingServiceConfig::SURFACE_DRY,
            'acceleration' => 5.0,
            'safetyFactor' => 2.0,
            'numberOfCups' => 4,
            'isFoodContact' => false,
        ];
    }

    /**
     * @return array<string, array{0: float, 1: float}>
     */
    public function getNumericInputRanges(): array
    {
        return [
            'massKg' => [0.1, 100.0],
            'acceleration' => [0.0, 50.0],
            'safetyFactor' => [1.5, 5.0],
        ];
    }

    /**
     * @return list<int>
     */
    public function getAllowedNumbersOfCups(): array
    {
        return [2, 4, 6, 8];
    }

    /**
     * @return list<string>
     */
    public function getAllowedLoadCases(): array
    {
        return [
            GripperSizingServiceConfig::LOAD_CASE_HORIZONTAL_VERTICAL_MOVE,
            GripperSizingServiceConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE,
            GripperSizingServiceConfig::LOAD_CASE_VERTICAL,
        ];
    }

    /**
     * @return list<string>
     */
    public function getAllowedSurfaces(): array
    {
        return [
            GripperSizingServiceConfig::SURFACE_DRY,
            GripperSizingServiceConfig::SURFACE_WET,
            GripperSizingServiceConfig::SURFACE_OILY,
            GripperSizingServiceConfig::SURFACE_ROUGH,
        ];
    }
}
