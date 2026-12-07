<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Calculator;

use DateTimeImmutable;
use Generated\Shared\Transfer\SspAssetWearPartStatusTransfer;
use Generated\Shared\Transfer\SspAssetWearPartTransfer;

interface WearPartDueCalculatorInterface
{
    /**
     * @var string
     */
    public const STATUS_OVERDUE = 'overdue';

    /**
     * @var string
     */
    public const STATUS_DUE_SOON = 'due_soon';

    /**
     * @var string
     */
    public const STATUS_OK = 'ok';

    public function calculate(
        SspAssetWearPartTransfer $sspAssetWearPartTransfer,
        int $wearIntervalMonths,
        DateTimeImmutable $today,
    ): SspAssetWearPartStatusTransfer;
}
