<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Business;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Pyz\Zed\ApplicationAdvisor\Business\ApplicationAdvisorBusinessFactory getFactory()
 */
class ApplicationAdvisorFacade extends AbstractFacade implements ApplicationAdvisorFacadeInterface
{
    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer
    {
        return $this->getFactory()
            ->createApplicationRequirementReader()
            ->readApplicationRequirements($applicationAdvisorRequestTransfer);
    }
}
