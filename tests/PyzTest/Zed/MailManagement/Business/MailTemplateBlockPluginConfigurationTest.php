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
use ReflectionMethod;
use Spryker\Zed\MailManagement\Business\MailManagementBusinessFactory;
use Spryker\Zed\MailManagementExtension\Dependency\Plugin\MailTemplateBlockPluginInterface;

/**
 * Guards the project's block plugin stack: it must reach the Business layer, and no two plugins may offer the same
 * block type, as one would shadow the other.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Zed
 * @group MailManagement
 * @group Business
 * @group MailTemplateBlockPluginConfigurationTest
 * Add your own group annotations below this line
 */
class MailTemplateBlockPluginConfigurationTest extends Unit
{
    protected MailManagementBusinessTester $tester;

    public function testEveryWiredBlockTypeIsResolvedByTheBusinessLayerExactlyOnce(): void
    {
        // Arrange
        $wiredBlockTypes = array_map(
            fn (MailTemplateBlockPluginInterface $mailTemplateBlockPlugin): string => (string)$mailTemplateBlockPlugin->getDefinition()->getType(),
            (new ReflectionMethod(MailManagementDependencyProvider::class, 'getMailTemplateBlockPlugins'))->invoke(new MailManagementDependencyProvider()),
        );

        // Act
        $resolvedBlockTypes = array_keys((new MailManagementBusinessFactory())->createMailTemplateBlockPluginResolver()->getBlockPluginsByType(null));

        // Assert
        $this->assertNotSame([], $wiredBlockTypes, 'The project wires no builder block at all.');
        $this->assertEqualsCanonicalizing($wiredBlockTypes, $resolvedBlockTypes);
    }
}
