<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Widget;

use Pyz\Yves\SspAssetWearPart\Form\SspAssetWearPartReorderForm;
use Spryker\Yves\Kernel\Widget\AbstractWidget;

/**
 * @method \Pyz\Yves\SspAssetWearPart\SspAssetWearPartFactory getFactory()
 */
class SspAssetWearPartWidget extends AbstractWidget
{
    /**
     * @var string
     */
    protected const PARAMETER_STATUS_COLLECTION = 'statusCollection';

    /**
     * @var string
     */
    protected const PARAMETER_REORDER_FORM = 'reorderForm';

    public function __construct(string $assetReference)
    {
        $this->addParameter(
            static::PARAMETER_STATUS_COLLECTION,
            $this->getFactory()->createWearPartStatusReader()->getWearPartStatusCollection($assetReference),
        );
        $this->addParameter(
            static::PARAMETER_REORDER_FORM,
            $this->getFactory()
                ->getSspAssetWearPartReorderForm([SspAssetWearPartReorderForm::FIELD_ASSET_REFERENCE => $assetReference])
                ->createView(),
        );
    }

    public static function getName(): string
    {
        return 'SspAssetWearPartWidget';
    }

    public static function getTemplate(): string
    {
        return '@SspAssetWearPart/views/ssp-asset-wear-part/ssp-asset-wear-part.twig';
    }
}
