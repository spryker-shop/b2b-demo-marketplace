<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ApplicationAdvisor;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \Pyz\Client\ApplicationAdvisor\ApplicationAdvisorFactory getFactory()
 */
class ApplicationAdvisorClient extends AbstractClient implements ApplicationAdvisorClientInterface
{
    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer
    {
        return $this->getFactory()
            ->createApplicationAdvisorStub()
            ->adviseApplication($applicationAdvisorRequestTransfer);
    }
}
