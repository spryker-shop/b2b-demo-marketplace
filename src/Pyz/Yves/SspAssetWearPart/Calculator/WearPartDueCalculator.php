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

class WearPartDueCalculator implements WearPartDueCalculatorInterface
{
    /**
     * @var string
     */
    protected const DATE_FORMAT = 'Y-m-d';

    public function __construct(protected int $dueSoonThresholdDays)
    {
    }

    public function calculate(
        SspAssetWearPartTransfer $sspAssetWearPartTransfer,
        int $wearIntervalMonths,
        DateTimeImmutable $today,
    ): SspAssetWearPartStatusTransfer {
        $lastReplacedAt = DateTimeImmutable::createFromFormat('!' . static::DATE_FORMAT, (string)$sspAssetWearPartTransfer->getLastReplacedAt());
        $lastReplacedAt = $lastReplacedAt ?: $today;
        $nextDueAt = $lastReplacedAt->modify(sprintf('+%d months', max(1, $wearIntervalMonths)));
        $daysUntilDue = (int)$today->diff($nextDueAt)->format('%r%a');

        return (new SspAssetWearPartStatusTransfer())
            ->setSku($sspAssetWearPartTransfer->getSku())
            ->setQuantity($sspAssetWearPartTransfer->getQuantity())
            ->setWearIntervalMonths($wearIntervalMonths)
            ->setLastReplacedAt($lastReplacedAt->format(static::DATE_FORMAT))
            ->setNextDueAt($nextDueAt->format(static::DATE_FORMAT))
            ->setDaysUntilDue($daysUntilDue)
            ->setStatus($this->resolveStatus($daysUntilDue));
    }

    protected function resolveStatus(int $daysUntilDue): string
    {
        if ($daysUntilDue < 0) {
            return static::STATUS_OVERDUE;
        }

        if ($daysUntilDue <= $this->dueSoonThresholdDays) {
            return static::STATUS_DUE_SOON;
        }

        return static::STATUS_OK;
    }
}
