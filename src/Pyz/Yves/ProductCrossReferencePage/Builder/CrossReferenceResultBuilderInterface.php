<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Builder;

use Generated\Shared\Transfer\CrossReferenceResultTransfer;

interface CrossReferenceResultBuilderInterface
{
    /**
     * @param list<\Generated\Shared\Transfer\CrossReferencePartLineTransfer> $crossReferencePartLineTransfers
     */
    public function build(array $crossReferencePartLineTransfers): CrossReferenceResultTransfer;
}
