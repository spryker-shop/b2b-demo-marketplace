<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor;

use Spryker\Yves\Kernel\AbstractBundleDependencyProvider;
use Spryker\Yves\Kernel\Container;

class ApplicationAdvisorDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string CLIENT_APPLICATION_ADVISOR = 'CLIENT_APPLICATION_ADVISOR';

    public const string CLIENT_PRODUCT_STORAGE = 'CLIENT_PRODUCT_STORAGE';

    public const string CLIENT_PRICE_PRODUCT_STORAGE = 'CLIENT_PRICE_PRODUCT_STORAGE';

    public const string SERVICE_GRIPPER_SIZING = 'SERVICE_GRIPPER_SIZING';

    public const string CLIENT_GLOSSARY_STORAGE = 'CLIENT_GLOSSARY_STORAGE';

    /**
     * @uses \Spryker\Yves\Form\Plugin\Application\FormApplicationPlugin::SERVICE_FORM_CSRF_PROVIDER
     */
    public const string SERVICE_FORM_CSRF_PROVIDER = 'form.csrf_provider';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addApplicationAdvisorClient($container);
        $container = $this->addProductStorageClient($container);
        $container = $this->addPriceProductStorageClient($container);
        $container = $this->addGripperSizingService($container);
        $container = $this->addGlossaryStorageClient($container);
        $container = $this->addCsrfProviderService($container);

        return $container;
    }

    private function addApplicationAdvisorClient(Container $container): Container
    {
        $container->set(static::CLIENT_APPLICATION_ADVISOR, function (Container $container) {
            return $container->getLocator()->applicationAdvisor()->client();
        });

        return $container;
    }

    private function addProductStorageClient(Container $container): Container
    {
        $container->set(static::CLIENT_PRODUCT_STORAGE, function (Container $container) {
            return $container->getLocator()->productStorage()->client();
        });

        return $container;
    }

    private function addPriceProductStorageClient(Container $container): Container
    {
        $container->set(static::CLIENT_PRICE_PRODUCT_STORAGE, function (Container $container) {
            return $container->getLocator()->priceProductStorage()->client();
        });

        return $container;
    }

    private function addGripperSizingService(Container $container): Container
    {
        $container->set(static::SERVICE_GRIPPER_SIZING, function (Container $container) {
            return $container->getLocator()->gripperSizing()->service();
        });

        return $container;
    }

    private function addGlossaryStorageClient(Container $container): Container
    {
        $container->set(static::CLIENT_GLOSSARY_STORAGE, function (Container $container) {
            return $container->getLocator()->glossaryStorage()->client();
        });

        return $container;
    }

    private function addCsrfProviderService(Container $container): Container
    {
        $container->set(static::SERVICE_FORM_CSRF_PROVIDER, function (Container $container) {
            return $container->getApplicationService(static::SERVICE_FORM_CSRF_PROVIDER);
        });

        return $container;
    }
}
