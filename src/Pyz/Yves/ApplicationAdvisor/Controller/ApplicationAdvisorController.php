<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor\Controller;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Generated\Shared\Transfer\GripperSizingResultTransfer;
use Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig;
use Pyz\Yves\ApplicationAdvisor\Plugin\Router\ApplicationAdvisorRouteProviderPlugin;
use Pyz\Yves\GripperSizing\Controller\GripperSizingController;
use Spryker\Yves\Kernel\View\View;
use SprykerShop\Yves\ShopApplication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * @method \Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorFactory getFactory()
 * @method \Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig getConfig()
 */
class ApplicationAdvisorController extends AbstractController
{
    public const string CSRF_TOKEN_ID_ASK = 'application-advisor-ask';

    private const string REQUEST_PARAMETER_TOKEN = '_token';

    private const string REQUEST_PARAMETER_MESSAGE = 'message';

    private const string REQUEST_PARAMETER_CONVERSATION = 'conversation';

    private const string GLOSSARY_KEY_CSRF_ERROR = 'form.csrf.error.text';

    private const string GLOSSARY_KEY_EMPTY_MESSAGE = 'application_advisor.message.empty';

    private const string GLOSSARY_KEY_NEED_MASS = 'application_advisor.message.need_mass';

    private const string VIEW_TEMPLATE = '@ApplicationAdvisor/views/application-advisor/application-advisor.twig';

    public function indexAction(Request $request): View|RedirectResponse
    {
        if (!$request->isMethod(Request::METHOD_POST)) {
            return $this->renderAdvisorView([], null, null, null);
        }

        if (!$this->isCsrfTokenValid($request)) {
            $this->addErrorMessage(self::GLOSSARY_KEY_CSRF_ERROR);

            return $this->redirectResponseInternal(ApplicationAdvisorRouteProviderPlugin::ROUTE_NAME_APPLICATION_ADVISOR);
        }

        $messageTransfers = $this->getFactory()->createConversationReader()->readConversation(
            (string)$request->request->get(self::REQUEST_PARAMETER_CONVERSATION, ''),
            (string)$request->request->get(self::REQUEST_PARAMETER_MESSAGE, ''),
        );

        if ($messageTransfers === [] || end($messageTransfers)->getRole() !== ApplicationAdvisorConfig::ROLE_USER) {
            $this->addErrorMessage(self::GLOSSARY_KEY_EMPTY_MESSAGE);

            return $this->redirectResponseInternal(ApplicationAdvisorRouteProviderPlugin::ROUTE_NAME_APPLICATION_ADVISOR);
        }

        $applicationAdvisorResponseTransfer = $this->getFactory()
            ->getApplicationAdvisorClient()
            ->adviseApplication($this->createApplicationAdvisorRequest($messageTransfers));

        return $this->renderAdvice($messageTransfers, $applicationAdvisorResponseTransfer);
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     */
    private function renderAdvice(array $messageTransfers, ApplicationAdvisorResponseTransfer $applicationAdvisorResponseTransfer): View
    {
        $adviceTransfer = $applicationAdvisorResponseTransfer->getAdvice();

        if (!$applicationAdvisorResponseTransfer->getIsSuccessful() || $adviceTransfer === null) {
            return $this->renderAdvisorView($messageTransfers, $applicationAdvisorResponseTransfer, null, null);
        }

        $gripperSizingRequestMapper = $this->getFactory()->createGripperSizingRequestMapper();

        if (!$gripperSizingRequestMapper->hasEnoughData($adviceTransfer)) {
            $messageTransfers = $this->appendAssistantMessage($messageTransfers, $this->getFollowUpQuestion((string)$adviceTransfer->getFollowUpQuestion()));

            return $this->renderAdvisorView($messageTransfers, $applicationAdvisorResponseTransfer, null, null);
        }

        $gripperSizingRequestTransfer = $gripperSizingRequestMapper->mapApplicationAdvisorStructuredToGripperSizingRequest(
            $adviceTransfer,
            new GripperSizingRequestTransfer(),
        );
        $gripperSizingResultTransfer = $this->getFactory()
            ->createGripperSetBuilder()
            ->build($gripperSizingRequestTransfer, $this->getLocale());
        $messageTransfers = $this->appendAssistantMessage($messageTransfers, (string)$adviceTransfer->getSummary());

        return $this->renderAdvisorView($messageTransfers, $applicationAdvisorResponseTransfer, $gripperSizingRequestTransfer, $gripperSizingResultTransfer);
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     */
    private function renderAdvisorView(
        array $messageTransfers,
        ?ApplicationAdvisorResponseTransfer $applicationAdvisorResponseTransfer,
        ?GripperSizingRequestTransfer $gripperSizingRequestTransfer,
        ?GripperSizingResultTransfer $gripperSizingResultTransfer,
    ): View {
        return $this->view(
            [
                'messages' => $messageTransfers,
                'conversationJson' => $this->getFactory()->createConversationReader()->encodeConversation($messageTransfers),
                'adviceResponse' => $applicationAdvisorResponseTransfer,
                'sizingRequest' => $gripperSizingRequestTransfer,
                'sizingResult' => $gripperSizingResultTransfer,
                'exampleMessageKeys' => $this->getFactory()->getConfig()->getExampleMessageGlossaryKeys(),
                'askTokenId' => static::CSRF_TOKEN_ID_ASK,
                'addToCartTokenId' => GripperSizingController::CSRF_TOKEN_ID_ADD_TO_CART,
                'roleUser' => ApplicationAdvisorConfig::ROLE_USER,
                'areaGripperUrl' => $this->getAreaGripperUrl(),
            ],
            [],
            self::VIEW_TEMPLATE,
        );
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     *
     * @return list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer>
     */
    private function appendAssistantMessage(array $messageTransfers, string $content): array
    {
        return $this->getFactory()->createConversationReader()->appendAssistantMessage($messageTransfers, $content);
    }

    /**
     * @param list<\Generated\Shared\Transfer\ApplicationAdvisorMessageTransfer> $messageTransfers
     */
    private function createApplicationAdvisorRequest(array $messageTransfers): ApplicationAdvisorRequestTransfer
    {
        $applicationAdvisorRequestTransfer = (new ApplicationAdvisorRequestTransfer())->setLocaleName($this->getLocale());

        foreach ($messageTransfers as $messageTransfer) {
            $applicationAdvisorRequestTransfer->addMessage($messageTransfer);
        }

        return $applicationAdvisorRequestTransfer;
    }

    private function isCsrfTokenValid(Request $request): bool
    {
        $token = (string)$request->request->get(self::REQUEST_PARAMETER_TOKEN, '');

        return $this->getFactory()
            ->getCsrfTokenManager()
            ->isTokenValid(new CsrfToken(static::CSRF_TOKEN_ID_ASK, $token));
    }

    private function getAreaGripperUrl(): string
    {
        $areaGripperUrls = $this->getFactory()->getConfig()->getAreaGripperCategoryUrls();
        $language = substr((string)$this->getLocale(), 0, 2);

        return $areaGripperUrls[$language] ?? $areaGripperUrls[ApplicationAdvisorConfig::DEFAULT_LANGUAGE];
    }

    private function getFollowUpQuestion(string $followUpQuestion): string
    {
        if ($followUpQuestion !== '') {
            return $followUpQuestion;
        }

        return $this->getFactory()->getGlossaryStorageClient()->translate(self::GLOSSARY_KEY_NEED_MASS, $this->getLocale());
    }
}
