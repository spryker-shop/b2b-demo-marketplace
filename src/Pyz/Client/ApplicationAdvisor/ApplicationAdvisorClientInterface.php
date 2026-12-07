<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ApplicationAdvisor;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;

interface ApplicationAdvisorClientInterface
{
    /**
     * Specification:
     * - Makes a Zed request that sends the buyer conversation to the AI application advisor.
     * - Returns the understood application parameters, or `isSuccessful = false` when the AI call fails.
     *
     * @api
     */
    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer;
}
