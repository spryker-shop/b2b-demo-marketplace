<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\MailManagement;

use Spryker\Shared\MailManagement\MailManagementConfig as SharedMailManagementConfig;
use Spryker\Zed\MailManagement\MailManagementConfig as SprykerMailManagementConfig;

class MailManagementConfig extends SprykerMailManagementConfig
{
    protected const string LAYOUT_NAME_HEADER_AND_FOOTER = 'header_and_footer';

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getLayouts(): array
    {
        return [
            static::LAYOUT_NAME_HEADER_AND_FOOTER => [
                SharedMailManagementConfig::LAYOUT_KEY_LABEL => 'Header and footer',
                SharedMailManagementConfig::LAYOUT_KEY_TEMPLATES => [
                    SharedMailManagementConfig::TEMPLATE_PART_HTML => '@CmsBlock/template/email-template-with-header-and-footer.html.twig',
                    SharedMailManagementConfig::TEMPLATE_PART_TEXT => '@CmsBlock/template/email-template-with-header-and-footer.text.twig',
                ],
            ],
        ];
    }

    public function getDefaultLayoutName(): string
    {
        return static::LAYOUT_NAME_HEADER_AND_FOOTER;
    }

    /**
     * @return array<string, string>
     */
    public function getCmsBlockTemplateToLayoutMap(): array
    {
        return [
            '@CmsBlock/template/email-template-with-header-and-footer.html.twig' => static::LAYOUT_NAME_HEADER_AND_FOOTER,
            '@CmsBlock/template/email-template-with-header-and-footer.text.twig' => static::LAYOUT_NAME_HEADER_AND_FOOTER,
            '@CmsBlock/template/email-template-empty.twig' => SharedMailManagementConfig::LAYOUT_NAME_NONE,
        ];
    }
}
