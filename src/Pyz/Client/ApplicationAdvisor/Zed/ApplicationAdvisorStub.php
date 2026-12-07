<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\ApplicationAdvisor\Zed;

use Generated\Shared\Transfer\ApplicationAdvisorRequestTransfer;
use Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class ApplicationAdvisorStub implements ApplicationAdvisorStubInterface
{
    private const string URL_ADVISE_APPLICATION = '/application-advisor/gateway/advise-application';

    public function __construct(private ZedRequestClientInterface $zedRequestClient)
    {
    }

    public function adviseApplication(ApplicationAdvisorRequestTransfer $applicationAdvisorRequestTransfer): ApplicationAdvisorResponseTransfer
    {
        /** @var \Generated\Shared\Transfer\ApplicationAdvisorResponseTransfer $applicationAdvisorResponseTransfer */
        $applicationAdvisorResponseTransfer = $this->zedRequestClient->call(self::URL_ADVISE_APPLICATION, $applicationAdvisorRequestTransfer);

        return $applicationAdvisorResponseTransfer;
    }
}
