<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Shared\Queue;

interface QueueConstants
{
    /**
     * Specification:
     * - Replaces every queue adapter with the in-memory adapter, so no broker connection is opened.
     * - Meant for broker-less development and test environments only, such as the SQLite host lane.
     *
     * @api
     *
     * @var string
     */
    public const ENABLE_IN_MEMORY_DEVELOPMENT_QUEUE = 'QUEUE:ENABLE_IN_MEMORY_DEVELOPMENT_QUEUE';
}
