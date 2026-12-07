<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart;

use Spryker\Yves\Kernel\AbstractBundleConfig;

class SspAssetWearPartConfig extends AbstractBundleConfig
{
    /**
     * @var int
     */
    protected const DUE_SOON_THRESHOLD_DAYS = 30;

    /**
     * @var string
     */
    protected const WEAR_INTERVAL_ATTRIBUTE_KEY = 'wear_interval_months';

    /**
     * @var int
     */
    protected const DEFAULT_WEAR_INTERVAL_MONTHS = 12;

    /**
     * Specification:
     * - A wear part is "due soon" when its next due date is within this number of days.
     *
     * @api
     */
    public function getDueSoonThresholdDays(): int
    {
        return static::DUE_SOON_THRESHOLD_DAYS;
    }

    /**
     * Specification:
     * - Product attribute that holds the change interval of a wear part in months.
     *
     * @api
     */
    public function getWearIntervalAttributeKey(): string
    {
        return static::WEAR_INTERVAL_ATTRIBUTE_KEY;
    }

    /**
     * Specification:
     * - Change interval in months when the product has no wear interval attribute.
     *
     * @api
     */
    public function getDefaultWearIntervalMonths(): int
    {
        return static::DEFAULT_WEAR_INTERVAL_MONTHS;
    }
}
