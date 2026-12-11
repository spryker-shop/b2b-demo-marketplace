<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\Queue;

use Spryker\Client\Kernel\Container;
use Spryker\Client\Queue\Model\Adapter\InMemoryQueueAdapter;
use Spryker\Client\Queue\QueueDependencyProvider as BaseQueueDependencyProvider;

/**
 * @method \Pyz\Client\Queue\QueueConfig getConfig()
 */
class QueueDependencyProvider extends BaseQueueDependencyProvider
{
    /**
     * @return array<\Spryker\Client\Queue\Model\Adapter\AdapterInterface>
     */
    protected function createQueueAdapters(Container $container): array
    {
        // Constructing the RabbitMQ adapter already opens a broker connection, so a broker-less
        // environment must not get it even though its queues are all routed to the in-memory adapter.
        if ($this->getConfig()->isInMemoryDevelopmentQueueEnabled()) {
            return [
                new InMemoryQueueAdapter(),
            ];
        }

        return [
            $container->getLocator()->rabbitMq()->client()->createQueueAdapter(),
            $container->getLocator()->symfonyMessenger()->client()->createQueueAdapter(),
        ];
    }
}
