<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\MailManagement;

use Spryker\Zed\Application\Communication\Plugin\Twig\ApplicationTwigPlugin;
use Spryker\Zed\Customer\Communication\Plugin\MailManagement\CustomerMailTemplatePreviewDataProviderPlugin;
use Spryker\Zed\Gui\Communication\Plugin\Twig\NumberFormatterTwigPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\ButtonMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\CmsBlockMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\DividerMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\HeadingMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\ImageMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\SpacerMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\TextMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\Communication\Plugin\MailManagement\TwigCodeMailTemplateBlockPlugin;
use Spryker\Zed\MailManagement\MailManagementDependencyProvider as SprykerMailManagementDependencyProvider;
use Spryker\Zed\Money\Communication\Plugin\Twig\MoneyTwigPlugin;
use Spryker\Zed\Sales\Communication\Plugin\MailManagement\OrderMailTemplatePreviewDataProviderPlugin;

class MailManagementDependencyProvider extends SprykerMailManagementDependencyProvider
{
    /**
     * @return array<\Spryker\Zed\MailManagementExtension\Dependency\Plugin\MailTemplatePreviewDataProviderPluginInterface>
     */
    protected function getMailTemplatePreviewDataProviderPlugins(): array
    {
        return [
            new CustomerMailTemplatePreviewDataProviderPlugin(),
            new OrderMailTemplatePreviewDataProviderPlugin(),
        ];
    }

    /**
     * @return array<\Spryker\Zed\MailManagementExtension\Dependency\Plugin\MailTemplateBlockPluginInterface>
     */
    protected function getMailTemplateBlockPlugins(): array
    {
        return [
            new HeadingMailTemplateBlockPlugin(),
            new TextMailTemplateBlockPlugin(),
            new ImageMailTemplateBlockPlugin(),
            new ButtonMailTemplateBlockPlugin(),
            new DividerMailTemplateBlockPlugin(),
            new SpacerMailTemplateBlockPlugin(),
            new CmsBlockMailTemplateBlockPlugin(),
            new TwigCodeMailTemplateBlockPlugin(),
        ];
    }

    /**
     * @return array<\Spryker\Shared\TwigExtension\Dependency\Plugin\TwigPluginInterface>
     */
    protected function getTwigPlugins(): array
    {
        return [
            new ApplicationTwigPlugin(),
            new MoneyTwigPlugin(),
            new NumberFormatterTwigPlugin(),
        ];
    }
}
