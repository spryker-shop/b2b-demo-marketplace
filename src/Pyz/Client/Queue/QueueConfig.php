<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\Queue;

use Pyz\Shared\Queue\QueueConstants;
use Spryker\Client\Queue\QueueConfig as SprykerQueueConfig;

class QueueConfig extends SprykerQueueConfig
{
    public function isInMemoryDevelopmentQueueEnabled(): bool
    {
        return $this->get(QueueConstants::ENABLE_IN_MEMORY_DEVELOPMENT_QUEUE, false);
    }
}
