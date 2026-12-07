<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business\Mapper;

use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorStructuredTransfer;
use Generated\Shared\Transfer\PromptResponseTransfer;

class ApplicationAdvisorResponseMapper
{
    public function mapPromptResponseToApplicationAdvisorResponse(PromptResponseTransfer $promptResponseTransfer): ApplicationAdvisorResponseTransfer
    {
        $applicationAdvisorResponseTransfer = (new ApplicationAdvisorResponseTransfer())->setIsSuccessful(false);
        $structuredMessage = $promptResponseTransfer->getStructuredMessage();

        if (!$promptResponseTransfer->getIsSuccessful() || !$structuredMessage instanceof ApplicationAdvisorStructuredTransfer) {
            return $applicationAdvisorResponseTransfer;
        }

        return $applicationAdvisorResponseTransfer
            ->setIsSuccessful(true)
            ->setAdvice($structuredMessage);
    }
}
