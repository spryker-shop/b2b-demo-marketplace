<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business\Builder;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorStructuredTransfer;
use Generated\Shared\Transfer\PromptMessageTransfer;
use Generated\Shared\Transfer\PromptRequestTransfer;
use Pyz\Zed\ApplicationAdvisor\ApplicationAdvisorConfig;

class AdvisorPromptRequestBuilder
{
    public function __construct(private ApplicationAdvisorConfig $config)
    {
    }

    public function buildPromptRequest(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): PromptRequestTransfer
    {
        return (new PromptRequestTransfer())
            ->setPromptMessage((new PromptMessageTransfer())->setContent($this->buildPromptContent($applicationAdvisorRequestTransfer)))
            ->setStructuredMessage(new ApplicationAdvisorStructuredTransfer())
            ->setAiConfigurationName($this->config->getAiConfigurationName())
            ->setMaxRetries($this->config->getPromptMaxRetries());
    }

    private function buildPromptContent(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): string
    {
        $conversation = [];

        foreach ($applicationAdvisorRequestTransfer->getMessages() as $applicationAdvisorMessageTransfer) {
            $conversation[] = [
                'role' => $applicationAdvisorMessageTransfer->getRole(),
                'content' => $applicationAdvisorMessageTransfer->getContent(),
            ];
        }

        return sprintf(
            "%s\n\nShop locale: %s (reply in the language of the buyer's last message, not the shop locale)\nConversation with the buyer (JSON, oldest first):\n%s",
            $this->config->getAdvisorInstructions(),
            (string)$applicationAdvisorRequestTransfer->getLocaleName(),
            (string)json_encode($conversation, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }
}
