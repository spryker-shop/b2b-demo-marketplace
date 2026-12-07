<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;

interface ApplicationAdvisorFacadeInterface
{
    /**
     * Specification:
     * - Sends the buyer conversation to the configured AI model with a structured output schema.
     * - Returns the understood application parameters (mass, load case, surface, acceleration, cups, food contact),
     *   a summary, assumptions and an optional follow-up question.
     * - Returns `isSuccessful = false` and no advice when the AI call fails or returns no structured data.
     * - Never recommends products; the storefront calculates the set.
     *
     * @api
     */
    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer;
}
