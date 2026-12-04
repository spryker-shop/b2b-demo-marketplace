<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\Event;

use Monolog\Level;
use Pyz\Shared\PtestTuning\PtestTuning;
use Spryker\Zed\Event\EventConfig as SprykerEventConfig;

class EventConfig extends SprykerEventConfig
{
    /**
     * @var string|int
     */
    protected const DEFAULT_EVENT_LOGGER_MIN_LEVEL = Level::Warning->value;

    /**
     * ptest PoC: messages per event queue task from Valkey, see PtestTuning.
     *
     * @return int
     */
    public function getEventQueueMessageChunkSize()
    {
        return PtestTuning::getPositiveInt(PtestTuning::KEY_EVENT_CHUNK) ?? parent::getEventQueueMessageChunkSize();
    }
}
