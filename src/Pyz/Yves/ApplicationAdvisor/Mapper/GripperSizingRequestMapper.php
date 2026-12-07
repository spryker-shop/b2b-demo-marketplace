<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor\Mapper;

use Generated\Shared\Transfer\ApplicationAdvisorStructuredTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig;

class GripperSizingRequestMapper
{
    public function __construct(private ApplicationAdvisorConfig $config)
    {
    }

    /**
     * Maps the AI result to a sizing request; values outside the allowed options or ranges fall back to the defaults.
     */
    public function mapApplicationAdvisorStructuredToGripperSizingRequest(
        ApplicationAdvisorStructuredTransfer $applicationAdvisorStructuredTransfer,
        GripperSizingRequestTransfer $gripperSizingRequestTransfer,
    ): GripperSizingRequestTransfer {
        return $gripperSizingRequestTransfer
            ->setMassKg($this->mapMass((float)$applicationAdvisorStructuredTransfer->getWorkpieceMassKg()))
            ->setLoadCase($this->mapOption((string)$applicationAdvisorStructuredTransfer->getLoadCase(), $this->config->getAllowedLoadCases(), $this->config->getDefaultLoadCase()))
            ->setSurface($this->mapOption((string)$applicationAdvisorStructuredTransfer->getSurface(), $this->config->getAllowedSurfaces(), $this->config->getDefaultSurface()))
            ->setAcceleration($this->mapAcceleration((float)$applicationAdvisorStructuredTransfer->getAccelerationMs2()))
            ->setSafetyFactor($this->config->getDefaultSafetyFactor())
            ->setNumberOfCups($this->mapNumberOfCups((int)$applicationAdvisorStructuredTransfer->getNumberOfCups()))
            ->setIsFoodContact((bool)$applicationAdvisorStructuredTransfer->getIsFoodContact());
    }

    public function hasEnoughData(ApplicationAdvisorStructuredTransfer $applicationAdvisorStructuredTransfer): bool
    {
        return (float)$applicationAdvisorStructuredTransfer->getWorkpieceMassKg() >= $this->config->getMinMassKg();
    }

    private function mapMass(float $massKg): float
    {
        return min(max($massKg, $this->config->getMinMassKg()), $this->config->getMaxMassKg());
    }

    private function mapAcceleration(float $acceleration): float
    {
        if ($acceleration <= 0.0) {
            return $this->config->getDefaultAcceleration();
        }

        return min($acceleration, $this->config->getMaxAcceleration());
    }

    private function mapNumberOfCups(int $numberOfCups): int
    {
        if (!in_array($numberOfCups, $this->config->getAllowedNumbersOfCups(), true)) {
            return $this->config->getDefaultNumberOfCups();
        }

        return $numberOfCups;
    }

    /**
     * @param list<string> $allowedOptions
     */
    private function mapOption(string $option, array $allowedOptions, string $defaultOption): string
    {
        if (!in_array($option, $allowedOptions, true)) {
            return $defaultOption;
        }

        return $option;
    }
}
