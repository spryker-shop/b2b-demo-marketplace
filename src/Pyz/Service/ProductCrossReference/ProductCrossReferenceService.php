<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Service\ProductCrossReference;

use Spryker\Service\Kernel\AbstractService;

/**
 * @method \Pyz\Service\ProductCrossReference\ProductCrossReferenceServiceFactory getFactory()
 */
class ProductCrossReferenceService extends AbstractService implements ProductCrossReferenceServiceInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function normalizeCompetitorSku(string $competitorSku): string
    {
        return $this->getFactory()
            ->createCompetitorSkuNormalizer()
            ->normalize($competitorSku);
    }
}
