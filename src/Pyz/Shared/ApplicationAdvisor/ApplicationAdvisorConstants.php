<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Shared\ApplicationAdvisor;

interface ApplicationAdvisorConstants
{
    /**
     * Specification:
     * - Name of the AI configuration (see `AiFoundationConstants::AI_CONFIGURATIONS`) that the application advisor uses.
     *
     * @api
     */
    public const string AI_CONFIGURATION_NAME = 'APPLICATION_ADVISOR:AI_CONFIGURATION_NAME';
}
