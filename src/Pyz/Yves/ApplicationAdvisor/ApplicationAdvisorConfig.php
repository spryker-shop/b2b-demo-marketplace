<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor;

use Pyz\Service\GripperSizing\GripperSizingConfig as GripperSizingServiceConfig;
use Spryker\Yves\Kernel\AbstractBundleConfig;

class ApplicationAdvisorConfig extends AbstractBundleConfig
{
    public const string ROLE_USER = 'user';

    public const string ROLE_ASSISTANT = 'assistant';

    public const string DEFAULT_LANGUAGE = 'en';

    private const int MAX_CONVERSATION_MESSAGES = 8;

    private const int MAX_MESSAGE_LENGTH = 1000;

    private const float MIN_MASS_KG = 0.1;

    private const float MAX_MASS_KG = 100.0;

    private const float DEFAULT_ACCELERATION = 5.0;

    private const float MAX_ACCELERATION = 50.0;

    private const float DEFAULT_SAFETY_FACTOR = 2.0;

    private const int DEFAULT_NUMBER_OF_CUPS = 4;

    public function getMaxConversationMessages(): int
    {
        return self::MAX_CONVERSATION_MESSAGES;
    }

    public function getMaxMessageLength(): int
    {
        return self::MAX_MESSAGE_LENGTH;
    }

    /**
     * @return list<string>
     */
    public function getAllowedRoles(): array
    {
        return [self::ROLE_USER, self::ROLE_ASSISTANT];
    }

    public function getMinMassKg(): float
    {
        return self::MIN_MASS_KG;
    }

    public function getMaxMassKg(): float
    {
        return self::MAX_MASS_KG;
    }

    public function getDefaultAcceleration(): float
    {
        return self::DEFAULT_ACCELERATION;
    }

    public function getMaxAcceleration(): float
    {
        return self::MAX_ACCELERATION;
    }

    public function getDefaultSafetyFactor(): float
    {
        return self::DEFAULT_SAFETY_FACTOR;
    }

    public function getDefaultNumberOfCups(): int
    {
        return self::DEFAULT_NUMBER_OF_CUPS;
    }

    public function getDefaultLoadCase(): string
    {
        return GripperSizingServiceConfig::LOAD_CASE_HORIZONTAL_VERTICAL_MOVE;
    }

    public function getDefaultSurface(): string
    {
        return GripperSizingServiceConfig::SURFACE_DRY;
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

    /**
     * @return array<string, string> Keys are two-letter languages.
     */
    public function getAreaGripperCategoryUrls(): array
    {
        return [
            'en' => '/en/vacuum-grippers-&-end-effectors',
            'de' => '/de/vakuum-greifsysteme-&-endeffektoren',
        ];
    }

    /**
     * @return list<string> Glossary keys of the example buyer questions.
     */
    public function getExampleMessageGlossaryKeys(): array
    {
        return [
            'application_advisor.example.oily_sheets',
            'application_advisor.example.food',
            'application_advisor.example.boxes',
        ];
    }
}
