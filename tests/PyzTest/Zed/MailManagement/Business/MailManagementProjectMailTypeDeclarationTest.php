<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Zed\MailManagement\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MailTemplateScanRequestTransfer;
use Pyz\Zed\Mail\MailDependencyProvider as ProjectMailDependencyProvider;
use PyzTest\Zed\MailManagement\MailManagementBusinessTester;
use Spryker\Zed\Kernel\Container;
use Spryker\Zed\Mail\MailDependencyProvider;
use Spryker\Zed\MailManagement\Business\MailManagementBusinessFactory;
use Spryker\Zed\MailManagement\MailManagementDependencyProvider;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Guards the project's mail plugin stack against data/configuration/mail_management.mail_types.yml: a mail type the project registers
 * but no declaration file declares would never reach the editor catalogue.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Zed
 * @group MailManagement
 * @group Business
 * @group MailManagementProjectMailTypeDeclarationTest
 * Add your own group annotations below this line
 */
class MailManagementProjectMailTypeDeclarationTest extends Unit
{
    protected const string MESSAGE_PART_UNDECLARED = 'is registered in the Mail module but not declared';

    protected MailManagementBusinessTester $tester;

    public function testEveryMailTypeTheProjectRegistersIsDeclared(): void
    {
        // Arrange
        $mailTypeBuilderPlugins = (new ProjectMailDependencyProvider())
            ->provideBusinessLayerDependencies(new Container())
            ->get(MailDependencyProvider::PLUGINS_MAIL_TYPE_BUILDER);
        $this->tester->setDependency(MailDependencyProvider::PLUGINS_MAIL_TYPE_BUILDER, $mailTypeBuilderPlugins);
        $this->tester->setDependency(MailManagementDependencyProvider::SERVICE_TWIG, new Environment(new ArrayLoader()));

        // Act
        $mailTemplateScanResponseTransfer = (new MailManagementBusinessFactory())->createMailTypeScanner()->scanMailTypeCollection(
            (new MailTemplateScanRequestTransfer())->setIsDryRun(true),
        );

        // Assert
        $this->assertTrue($mailTemplateScanResponseTransfer->getIsSuccessful());
        $this->assertNotSame([], $mailTypeBuilderPlugins, 'The project registers no mail type at all.');
        $undeclaredMailTypes = [];

        foreach ($mailTemplateScanResponseTransfer->getWarnings() as $mailTemplateViolationTransfer) {
            if (!str_contains((string)$mailTemplateViolationTransfer->getMessage(), static::MESSAGE_PART_UNDECLARED)) {
                continue;
            }

            $undeclaredMailTypes[] = (string)$mailTemplateViolationTransfer->getMailType();
        }

        $this->assertSame([], $undeclaredMailTypes, 'Mail types registered in the project but not declared in data/configuration/mail_management.mail_types.yml.');
    }
}
