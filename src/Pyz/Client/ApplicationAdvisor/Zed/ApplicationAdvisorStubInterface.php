<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ApplicationAdvisor\Zed;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;

interface ApplicationAdvisorStubInterface
{
    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer;
}
