<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor;

use Pyz\Client\ApplicationAdvisor\ApplicationAdvisorClientInterface;
use Pyz\Service\GripperSizing\GripperSizingServiceInterface;
use Pyz\Yves\ApplicationAdvisor\Mapper\GripperSizingRequestMapper;
use Pyz\Yves\ApplicationAdvisor\Reader\ConversationReader;
use Pyz\Yves\GripperSizing\Builder\GripperSetBuilder;
use Pyz\Yves\GripperSizing\GripperSizingConfig;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\PriceProductStorage\PriceProductStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * @method \Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig getConfig()
 */
class ApplicationAdvisorFactory extends AbstractFactory
{
    public function createConversationReader(): ConversationReader
    {
        return new ConversationReader($this->getConfig());
    }

    public function createGripperSizingRequestMapper(): GripperSizingRequestMapper
    {
        return new GripperSizingRequestMapper($this->getConfig());
    }

    /**
     * Demo shortcut: reuses the set builder of the GripperSizing module, so the AI advisor and the manual
     * sizing assistant recommend exactly the same sets. In production, move the builder into a shared Client.
     */
    public function createGripperSetBuilder(): GripperSetBuilder
    {
        return new GripperSetBuilder(
            new GripperSizingConfig(),
            $this->getGripperSizingService(),
            $this->getProductStorageClient(),
            $this->getPriceProductStorageClient(),
        );
    }

    public function getApplicationAdvisorClient(): ApplicationAdvisorClientInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::CLIENT_APPLICATION_ADVISOR);
    }

    public function getProductStorageClient(): ProductStorageClientInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::CLIENT_PRODUCT_STORAGE);
    }

    public function getPriceProductStorageClient(): PriceProductStorageClientInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::CLIENT_PRICE_PRODUCT_STORAGE);
    }

    public function getGripperSizingService(): GripperSizingServiceInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::SERVICE_GRIPPER_SIZING);
    }

    public function getCsrfTokenManager(): CsrfTokenManagerInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::SERVICE_FORM_CSRF_PROVIDER);
    }

    public function getGlossaryStorageClient(): GlossaryStorageClientInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::CLIENT_GLOSSARY_STORAGE);
    }
}
