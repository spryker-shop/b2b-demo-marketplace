<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor\Reader;

use Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer;
use Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig;

class ConversationReader
{
    private const string KEY_ROLE = 'role';

    private const string KEY_CONTENT = 'content';

    public function __construct(private ApplicationAdvisorConfig $config)
    {
    }

    /**
     * Reads the earlier messages from the hidden form field and appends the new buyer message.
     * Invalid entries are dropped; only the newest messages within the configured limit are kept.
     *
     * @return list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer>
     */
    public function readConversation(string $conversationJson, string $newMessage): array
    {
        $messageTransfers = $this->readEarlierMessages($conversationJson);
        $newMessage = $this->normalizeContent($newMessage);

        if ($newMessage !== '') {
            $messageTransfers[] = $this->createMessageTransfer(ApplicationAdvisorConfig::ROLE_USER, $newMessage);
        }

        return array_slice($messageTransfers, -$this->config->getMaxConversationMessages());
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     *
     * @return list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer>
     */
    public function appendAssistantMessage(array $messageTransfers, string $content): array
    {
        $content = $this->normalizeContent($content);

        if ($content === '') {
            return $messageTransfers;
        }

        $messageTransfers[] = $this->createMessageTransfer(ApplicationAdvisorConfig::ROLE_ASSISTANT, $content);

        return array_slice($messageTransfers, -$this->config->getMaxConversationMessages());
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     */
    public function encodeConversation(array $messageTransfers): string
    {
        $conversation = [];

        foreach ($messageTransfers as $messageTransfer) {
            $conversation[] = [self::KEY_ROLE => $messageTransfer->getRole(), self::KEY_CONTENT => $messageTransfer->getContent()];
        }

        return (string)json_encode($conversation, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer>
     */
    private function readEarlierMessages(string $conversationJson): array
    {
        $conversation = json_decode($conversationJson, true);

        if (!is_array($conversation)) {
            return [];
        }

        $messageTransfers = [];

        foreach ($conversation as $message) {
            $messageTransfer = $this->findMessageTransfer($message);

            if ($messageTransfer === null) {
                continue;
            }

            $messageTransfers[] = $messageTransfer;
        }

        return $messageTransfers;
    }

    private function findMessageTransfer(mixed $message): ?ApplicationAdvisorMessageTransfer
    {
        if (!is_array($message) || !is_string($message[self::KEY_ROLE] ?? null) || !is_string($message[self::KEY_CONTENT] ?? null)) {
            return null;
        }

        $content = $this->normalizeContent($message[self::KEY_CONTENT]);

        if (!in_array($message[self::KEY_ROLE], $this->config->getAllowedRoles(), true) || $content === '') {
            return null;
        }

        return $this->createMessageTransfer($message[self::KEY_ROLE], $content);
    }

    private function normalizeContent(string $content): string
    {
        return mb_substr(trim(strip_tags($content)), 0, $this->config->getMaxMessageLength());
    }

    private function createMessageTransfer(string $role, string $content): ApplicationAdvisorMessageTransfer
    {
        return (new ApplicationAdvisorMessageTransfer())
            ->setRole($role)
            ->setContent($content);
    }
}
