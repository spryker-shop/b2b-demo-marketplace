<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Yves\SspAssetWearPart\Calculator;

use Codeception\Test\Unit;
use DateTimeImmutable;
use Generated\Shared\Transfer\SspAssetWearPartTransfer;
use Pyz\Yves\SspAssetWearPart\Calculator\WearPartDueCalculator;
use Pyz\Yves\SspAssetWearPart\Calculator\WearPartDueCalculatorInterface;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Yves
 * @group SspAssetWearPart
 * @group Calculator
 * @group WearPartDueCalculatorTest
 * Add your own group annotations below this line
 */
class WearPartDueCalculatorTest extends Unit
{
    /**
     * @var int
     */
    protected const DUE_SOON_THRESHOLD_DAYS = 30;

    /**
     * @var string
     */
    protected const TODAY = '2026-12-07';

    /**
     * @dataProvider calculateDataProvider
     */
    public function testCalculateReturnsExpectedDueDateAndStatus(
        string $lastReplacedAt,
        int $wearIntervalMonths,
        string $expectedNextDueAt,
        int $expectedDaysUntilDue,
        string $expectedStatus,
    ): void {
        // Arrange
        $calculator = new WearPartDueCalculator(static::DUE_SOON_THRESHOLD_DAYS);
        $sspAssetWearPartTransfer = (new SspAssetWearPartTransfer())
            ->setSku('90.09.01.70250')
            ->setQuantity(2)
            ->setLastReplacedAt($lastReplacedAt);

        // Act
        $statusTransfer = $calculator->calculate(
            $sspAssetWearPartTransfer,
            $wearIntervalMonths,
            new DateTimeImmutable(static::TODAY),
        );

        // Assert
        $this->assertSame($expectedNextDueAt, $statusTransfer->getNextDueAt());
        $this->assertSame($expectedDaysUntilDue, $statusTransfer->getDaysUntilDue());
        $this->assertSame($expectedStatus, $statusTransfer->getStatus());
        $this->assertSame(2, $statusTransfer->getQuantity());
        $this->assertSame($wearIntervalMonths, $statusTransfer->getWearIntervalMonths());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function calculateDataProvider(): array
    {
        return [
            'overdue part' => ['2026-05-20', 6, '2026-11-20', -17, WearPartDueCalculatorInterface::STATUS_OVERDUE],
            'part due within the threshold' => ['2026-06-25', 6, '2026-12-25', 18, WearPartDueCalculatorInterface::STATUS_DUE_SOON],
            'part due exactly at the threshold' => ['2025-01-06', 24, '2027-01-06', 30, WearPartDueCalculatorInterface::STATUS_DUE_SOON],
            'part that is OK' => ['2026-03-02', 12, '2027-03-02', 85, WearPartDueCalculatorInterface::STATUS_OK],
        ];
    }
}
