<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ApplicationAdvisor;

use Pyz\Client\ApplicationAdvisor\Zed\ApplicationAdvisorStub;
use Pyz\Client\ApplicationAdvisor\Zed\ApplicationAdvisorStubInterface;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class ApplicationAdvisorFactory extends AbstractFactory
{
    public function createApplicationAdvisorStub(): ApplicationAdvisorStubInterface
    {
        return new ApplicationAdvisorStub($this->getZedRequestClient());
    }

    public function getZedRequestClient(): ZedRequestClientInterface
    {
        return $this->getProvidedDependency(ApplicationAdvisorDependencyProvider::CLIENT_ZED_REQUEST);
    }
}
