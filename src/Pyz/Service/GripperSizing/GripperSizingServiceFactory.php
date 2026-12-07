<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\GripperSizing;

use Pyz\Service\GripperSizing\Calculator\HoldingForceCalculator;
use Pyz\Service\GripperSizing\Selector\SuctionCupSelector;
use Pyz\Service\GripperSizing\Selector\VacuumGeneratorSelector;
use Spryker\Service\Kernel\AbstractServiceFactory;

/**
 * @method \Pyz\Service\GripperSizing\GripperSizingConfig getConfig()
 */
class GripperSizingServiceFactory extends AbstractServiceFactory
{
    public function createHoldingForceCalculator(): HoldingForceCalculator
    {
        return new HoldingForceCalculator($this->getConfig());
    }

    public function createSuctionCupSelector(): SuctionCupSelector
    {
        return new SuctionCupSelector();
    }

    public function createVacuumGeneratorSelector(): VacuumGeneratorSelector
    {
        return new VacuumGeneratorSelector($this->getConfig());
    }
}
