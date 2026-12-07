<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business;

use Pyz\Zed\ApplicationAdvisor\ApplicationAdvisorDependencyProvider;
use Pyz\Zed\ApplicationAdvisor\Business\Builder\AdvisorPromptRequestBuilder;
use Pyz\Zed\ApplicationAdvisor\Business\Mapper\ApplicationAdvisorResponseMapper;
use Pyz\Zed\ApplicationAdvisor\Business\Reader\ApplicationRequirementReader;
use Spryker\Zed\AiFoundation\Business\AiFoundationFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;

/**
 * @method \Pyz\Zed\ApplicationAdvisor\ApplicationAdvisorConfig getConfig()
 */
class ApplicationAdvisorBusinessFactory extends AbstractBusinessFactory
{
    public function createApplicationRequirementReader(): ApplicationRequirementReader
    {
        return new ApplicationRequirementReader(
            $this->createAdvisorPromptRequestBuilder(),
            $this->getAiFoundationFacade(),
            $this->createApplicationAdvisorResponseMapper(),
        );
    }

    public function createAdvisorPromptRequestBuilder(): AdvisorPromptRequestBuilder
    {
        return new AdvisorPromptRequestBuilder($this->getConfig());
    }

    public function createApplicationAdvisorResponseMapper(): ApplicationAdvisorResponseMapper
    {
        return new ApplicationAdvisorResponseMapper();
    }

    public function getAiFoundationFacade(): AiFoundationFacadeInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::FACADE_AI_FOUNDATION);
    }
}
