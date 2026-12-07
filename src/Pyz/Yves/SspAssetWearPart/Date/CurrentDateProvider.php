<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Date;

use DateTimeImmutable;

class CurrentDateProvider implements CurrentDateProviderInterface
{
    public function getToday(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }
}
