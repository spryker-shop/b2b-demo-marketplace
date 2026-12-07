<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business\Reader;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Pyz\Zed\ApplicationAdvisor\Business\Builder\AdvisorPromptRequestBuilder;
use Pyz\Zed\ApplicationAdvisor\Business\Mapper\ApplicationAdvisorResponseMapper;
use Spryker\Zed\AiFoundation\Business\AiFoundationFacadeInterface;

class ApplicationRequirementReader
{
    public function __construct(
        private AdvisorPromptRequestBuilder $advisorPromptRequestBuilder,
        private AiFoundationFacadeInterface $aiFoundationFacade,
        private ApplicationAdvisorResponseMapper $applicationAdvisorResponseMapper,
    ) {
    }

    public function readApplicationRequirements(
        ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer,
    ): ApplicationAdvisorResponseTransfer {
        if ($applicationAdvisorRequestTransfer->getMessages()->count() === 0) {
            return (new ApplicationAdvisorResponseTransfer())->setIsSuccessful(false);
        }

        $promptResponseTransfer = $this->aiFoundationFacade->prompt(
            $this->advisorPromptRequestBuilder->buildPromptRequest($applicationAdvisorRequestTransfer),
        );

        return $this->applicationAdvisorResponseMapper->mapPromptResponseToApplicationAdvisorResponse($promptResponseTransfer);
    }
}
