<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing\Reader;

use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Yves\GripperSizing\GripperSizingConfig;
use Symfony\Component\HttpFoundation\Request;

class GripperSizingRequestReader
{
    public function __construct(private GripperSizingConfig $config)
    {
    }

    public function getDefaultRequest(): GripperSizingRequestTransfer
    {
        return (new GripperSizingRequestTransfer())->fromArray($this->config->getDefaultRequestValues());
    }

    /**
     * Reads the posted form. Values out of range are moved to the nearest limit; unknown options fall back to the default.
     */
    public function readFromRequest(Request $request): GripperSizingRequestTransfer
    {
        $defaultValues = $this->config->getDefaultRequestValues();
        $numericInputRanges = $this->config->getNumericInputRanges();

        return (new GripperSizingRequestTransfer())
            ->setMassKg($this->readNumber($request, 'massKg', $numericInputRanges['massKg'], (float)$defaultValues['massKg']))
            ->setAcceleration($this->readNumber($request, 'acceleration', $numericInputRanges['acceleration'], (float)$defaultValues['acceleration']))
            ->setSafetyFactor($this->readNumber($request, 'safetyFactor', $numericInputRanges['safetyFactor'], (float)$defaultValues['safetyFactor']))
            ->setLoadCase($this->readOption($request, 'loadCase', $this->config->getAllowedLoadCases(), (string)$defaultValues['loadCase']))
            ->setSurface($this->readOption($request, 'surface', $this->config->getAllowedSurfaces(), (string)$defaultValues['surface']))
            ->setNumberOfCups($this->readNumberOfCups($request, (int)$defaultValues['numberOfCups']))
            ->setIsFoodContact($request->request->getBoolean('isFoodContact'));
    }

    /**
     * @param array<int, float> $range
     */
    private function readNumber(Request $request, string $fieldName, array $range, float $defaultValue): float
    {
        $value = str_replace(',', '.', (string)$request->request->get($fieldName, ''));

        if (!is_numeric($value)) {
            return $defaultValue;
        }

        return min(max((float)$value, $range[0]), $range[1]);
    }

    /**
     * @param list<string> $allowedValues
     */
    private function readOption(Request $request, string $fieldName, array $allowedValues, string $defaultValue): string
    {
        $value = (string)$request->request->get($fieldName, '');

        return in_array($value, $allowedValues, true) ? $value : $defaultValue;
    }

    private function readNumberOfCups(Request $request, int $defaultValue): int
    {
        $value = $request->request->getInt('numberOfCups');

        return in_array($value, $this->config->getAllowedNumbersOfCups(), true) ? $value : $defaultValue;
    }
}
