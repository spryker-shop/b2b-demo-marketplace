<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Parser;

use Generated\Shared\Transfer\CrossReferencePartLineTransfer;
use Pyz\Yves\ProductCrossReferencePage\ProductCrossReferencePageConfig;

class PartListParser implements PartListParserInterface
{
    public function __construct(protected ProductCrossReferencePageConfig $config)
    {
    }

    /**
     * @return list<\Generated\Shared\Transfer\CrossReferencePartLineTransfer>
     */
    public function parse(string $partList): array
    {
        $crossReferencePartLineTransfers = [];
        $lines = preg_split('/\R/u', $partList) ?: [];

        foreach ($lines as $line) {
            if (count($crossReferencePartLineTransfers) >= $this->config->getMaxPartLines()) {
                break;
            }

            $crossReferencePartLineTransfer = $this->parseLine($line);

            if ($crossReferencePartLineTransfer === null) {
                continue;
            }

            $crossReferencePartLineTransfers[] = $crossReferencePartLineTransfer;
        }

        return $crossReferencePartLineTransfers;
    }

    protected function parseLine(string $line): ?CrossReferencePartLineTransfer
    {
        $parts = preg_split($this->config->getPartLineSeparatorPattern(), $line, 2) ?: [];
        $input = trim((string)($parts[0] ?? ''));

        if ($input === '') {
            return null;
        }

        return (new CrossReferencePartLineTransfer())
            ->setInput($input)
            ->setQuantity($this->parseQuantity((string)($parts[1] ?? '')));
    }

    protected function parseQuantity(string $quantity): int
    {
        $quantity = (int)trim($quantity);

        if ($quantity < 1) {
            return 1;
        }

        return min($quantity, $this->config->getMaxQuantity());
    }
}
