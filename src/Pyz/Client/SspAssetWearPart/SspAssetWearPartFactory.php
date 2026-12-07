<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SspAssetWearPart;

use Pyz\Client\SspAssetWearPart\Zed\SspAssetWearPartStub;
use Pyz\Client\SspAssetWearPart\Zed\SspAssetWearPartStubInterface;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class SspAssetWearPartFactory extends AbstractFactory
{
    public function createSspAssetWearPartStub(): SspAssetWearPartStubInterface
    {
        return new SspAssetWearPartStub($this->getZedRequestClient());
    }

    public function getZedRequestClient(): ZedRequestClientInterface
    {
        return $this->getProvidedDependency(SspAssetWearPartDependencyProvider::CLIENT_ZED_REQUEST);
    }
}
