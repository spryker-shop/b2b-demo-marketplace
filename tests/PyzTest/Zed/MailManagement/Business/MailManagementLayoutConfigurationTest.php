<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Zed\MailManagement\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MailTransfer;
use Pyz\Zed\MailManagement\MailManagementDependencyProvider;
use PyzTest\Zed\MailManagement\MailManagementBusinessTester;
use Spryker\Shared\MailManagement\MailManagementConfig as SharedMailManagementConfig;
use Spryker\Zed\CmsBlock\Communication\Plugin\Twig\CmsBlockTemplateTwigLoaderPlugin;
use Spryker\Zed\CmsBlock\Communication\Plugin\Twig\CmsBlockTwigExtensionPlugin;
use Spryker\Zed\Kernel\Container;
use Spryker\Zed\MailManagement\MailManagementConfig;
use Spryker\Zed\MailManagement\MailManagementDependencyProvider as SprykerMailManagementDependencyProvider;
use Spryker\Zed\Twig\Communication\Plugin\FilesystemTwigLoaderPlugin;
use Twig\Environment;
use Twig\Loader\ChainLoader;

/**
 * Guards the project's mail layout configuration against the templates it names. A layout is a template
 * name in a config array: nothing fails at boot when the name is wrong or when the template stops
 * exposing the `content` block, and the first symptom would be a sent mail with no body in it.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Zed
 * @group MailManagement
 * @group Business
 * @group MailManagementLayoutConfigurationTest
 * Add your own group annotations below this line
 */
class MailManagementLayoutConfigurationTest extends Unit
{
    protected const string CONTENT_MARKER = 'layout-content-marker';

    protected const string SOURCE_FORMAT = "{%% extends '%s' %%}{%% block %s %%}%s{%% endblock %%}";

    protected MailManagementBusinessTester $tester;

    public function testEveryConfiguredLayoutRendersTheAuthoredBodyInsideItsChrome(): void
    {
        // Arrange
        $twigEnvironment = $this->createTwigEnvironment();
        $layouts = $this->getMailManagementConfig()->getLayouts();

        // Assert
        $this->assertNotSame([], $layouts, 'The project configures no mail layout at all.');

        foreach ($layouts as $layoutName => $layout) {
            foreach ($layout[SharedMailManagementConfig::LAYOUT_KEY_TEMPLATES] as $templatePart => $templateName) {
                // Act
                $renderedBody = $twigEnvironment
                    ->createTemplate(sprintf(
                        static::SOURCE_FORMAT,
                        $templateName,
                        SharedMailManagementConfig::LAYOUT_CONTENT_BLOCK_NAME,
                        static::CONTENT_MARKER,
                    ))
                    ->render([SharedMailManagementConfig::TEMPLATE_CONTEXT_ROOT_KEY => new MailTransfer()]);

                // Assert
                $this->assertStringContainsString(
                    static::CONTENT_MARKER,
                    $renderedBody,
                    sprintf('Layout "%s" drops the authored %s body instead of rendering it.', $layoutName, $templatePart),
                );
                $this->assertNotSame(
                    static::CONTENT_MARKER,
                    trim($renderedBody),
                    sprintf('Layout "%s" puts no chrome around the %s body, so it is not a layout.', $layoutName, $templatePart),
                );
            }
        }
    }

    public function testTheDefaultLayoutIsOneTheConfigurationDeclares(): void
    {
        // Arrange
        $mailManagementConfig = $this->getMailManagementConfig();

        // Assert
        $this->assertContains(
            $mailManagementConfig->getDefaultLayoutName(),
            array_merge([SharedMailManagementConfig::LAYOUT_NAME_NONE], array_keys($mailManagementConfig->getLayouts())),
            'Every mail type without a layout of its own falls back to a layout name nothing declares.',
        );
    }

    public function testEveryCmsBlockTemplateMapsToALayoutTheConfigurationDeclares(): void
    {
        // Arrange
        $mailManagementConfig = $this->getMailManagementConfig();
        $declaredLayoutNames = array_merge(
            [SharedMailManagementConfig::LAYOUT_NAME_NONE],
            array_keys($mailManagementConfig->getLayouts()),
        );

        // Assert
        foreach ($mailManagementConfig->getCmsBlockTemplateToLayoutMap() as $templateName => $layoutName) {
            $this->assertContains(
                $layoutName,
                $declaredLayoutNames,
                sprintf('CMS block template "%s" converts to a layout nothing declares.', $templateName),
            );
        }
    }

    protected function getMailManagementConfig(): MailManagementConfig
    {
        /** @var \Spryker\Zed\MailManagement\MailManagementConfig $mailManagementConfig */
        $mailManagementConfig = $this->tester->getModuleConfig();

        return $mailManagementConfig;
    }

    /**
     * The mail Twig environment the project's MailManagement dependency provider builds on top of the loaders
     * the Zed application gives the mail renderer, so a layout renders with exactly the functions and filters
     * a sent mail has, including the project's mail Twig plugins.
     */
    protected function createTwigEnvironment(): Environment
    {
        $applicationTwigEnvironment = new Environment(new ChainLoader([
            (new FilesystemTwigLoaderPlugin())->getLoader(),
            (new CmsBlockTemplateTwigLoaderPlugin())->getLoader(),
        ]), ['cache' => false, 'strict_variables' => false]);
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
