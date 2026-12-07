<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Service\ProductCrossReference\Normalizer;

use Codeception\Test\Unit;
use Pyz\Service\ProductCrossReference\Normalizer\CompetitorSkuNormalizer;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Service
 * @group ProductCrossReference
 * @group Normalizer
 * @group CompetitorSkuNormalizerTest
 * Add your own group annotations below this line
 */
class CompetitorSkuNormalizerTest extends Unit
{
    /**
     * @dataProvider competitorSkuDataProvider
     */
    public function testNormalizeRemovesSeparatorsAndConvertsToUpperCase(string $competitorSku, string $expectedResult): void
    {
        // Arrange
        $competitorSkuNormalizer = new CompetitorSkuNormalizer();

        // Act
        $result = $competitorSkuNormalizer->normalize($competitorSku);

        // Assert
        $this->assertSame($expectedResult, $result);
    }

    /**
     * @return array<string, list<string>>
     */
    public function competitorSkuDataProvider(): array
    {
        return [
            'dashes and lower case' => ['vp-b50-nbr', 'VPB50NBR'],
            'dots' => ['ag.200.040', 'AG200040'],
            'spaces and slash' => ['PT 3/2-NC-18', 'PT32NC18'],
            'surrounding white space and tab' => [" \tVP_EJ_10 ", 'VPEJ10'],
            'already normalized' => ['LMSEAL250', 'LMSEAL250'],
            'only separators' => [' - . ', ''],
        ];
    }
}
