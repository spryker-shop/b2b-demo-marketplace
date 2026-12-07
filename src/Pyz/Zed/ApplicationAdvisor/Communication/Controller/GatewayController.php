<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor\Communication\Controller;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;

/**
 * @method \Pyz\Zed\ApplicationAdvisor\Business\ApplicationAdvisorFacadeInterface getFacade()
 */
class GatewayController extends AbstractGatewayController
{
    public function adviseApplicationAction(
        ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer,
    ): ApplicationAdvisorResponseTransfer {
        return $this->getFacade()->adviseApplication($applicationAdvisorRequestTransfer);
    }
}
