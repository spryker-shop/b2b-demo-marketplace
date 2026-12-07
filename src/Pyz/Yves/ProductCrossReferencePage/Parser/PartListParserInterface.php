<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Parser;

interface PartListParserInterface
{
    /**
     * @return list<\Generated\Shared\Transfer\CrossReferencePartLineTransfer>
     */
    public function parse(string $partList): array;
}
