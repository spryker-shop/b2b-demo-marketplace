<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Zed\MailManagement\Business;

use Codeception\Test\Unit;
use Pyz\Zed\MailManagement\MailManagementDependencyProvider;
use PyzTest\Zed\MailManagement\MailManagementBusinessTester;
use Spryker\Zed\CmsBlock\Communication\Plugin\Twig\CmsBlockTwigExtensionPlugin;
use Spryker\Zed\Kernel\Container;
use Spryker\Zed\MailManagement\MailManagementDependencyProvider as SprykerMailManagementDependencyProvider;
use Twig\Environment;
use Twig\Error\SyntaxError;
use Twig\Loader\ArrayLoader;
use Twig\Source;

/**
 * Guards the project's mail Twig plugin stack against the shipped mail templates. The mail environment copies the
 * application's Twig extensions only, so a filter or function that a Twig plugin registers directly on the application
 * environment (`money`, `formatInt`) is unknown to it unless the project wires that plugin for mail too; the mail is then
 * not sent.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Zed
 * @group MailManagement
 * @group Business
 * @group MailManagementShippedMailTemplateTwigTest
 * Add your own group annotations below this line
 */
class MailManagementShippedMailTemplateTwigTest extends Unit
{
    protected const string MAIL_TEMPLATE_PATH_PATTERN = '%s/src/*/Zed/*/Presentation/Mail/*.twig';

    protected MailManagementBusinessTester $tester;

    public function testEveryShippedMailTemplateParsesInTheMailTwigEnvironment(): void
    {
        // Arrange
        $twigEnvironment = $this->resolveMailTwigEnvironment();
        $mailTemplatePaths = glob(sprintf(static::MAIL_TEMPLATE_PATH_PATTERN, APPLICATION_ROOT_DIR)) ?: [];
        $syntaxErrors = [];

        // Act
        foreach ($mailTemplatePaths as $mailTemplatePath) {
            try {
                $twigEnvironment->parse($twigEnvironment->tokenize(new Source((string)file_get_contents($mailTemplatePath), $mailTemplatePath)));
            } catch (SyntaxError $syntaxError) {
                $syntaxErrors[] = sprintf('%s: %s', $mailTemplatePath, $syntaxError->getRawMessage());
            }
        }

        // Assert
        $this->assertNotSame([], $mailTemplatePaths, 'No shipped mail template was found.');
        $this->assertSame([], $syntaxErrors, 'Shipped mail templates that the mail Twig environment cannot parse.');
    }

    /**
     * The application environment carries the extensions the Zed application registers for mail, as in production.
     */
    protected function resolveMailTwigEnvironment(): Environment
    {
        $applicationTwigEnvironment = new Environment(new ArrayLoader());
        $applicationTwigEnvironment->addExtension(new CmsBlockTwigExtensionPlugin());

        $container = new class ([SprykerMailManagementDependencyProvider::SERVICE_TWIG => $applicationTwigEnvironment]) extends Container {
            /**
             * @param array<string, mixed> $applicationServices
             */
            public function __construct(protected array $applicationServices)
            {
                parent::__construct();
            }

            public function getApplicationService(string $id): mixed
            {
                return $this->applicationServices[$id];
            }
        };

        (new MailManagementDependencyProvider())->provideBusinessLayerDependencies($container);

        return $container->get(SprykerMailManagementDependencyProvider::SERVICE_TWIG);
    }
}
