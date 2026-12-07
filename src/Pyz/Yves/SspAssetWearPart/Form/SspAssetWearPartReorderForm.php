<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @method \Pyz\Yves\SspAssetWearPart\SspAssetWearPartConfig getConfig()
 */
class SspAssetWearPartReorderForm extends AbstractType
{
    /**
     * @var string
     */
    public const FIELD_ASSET_REFERENCE = 'assetReference';

    public function getBlockPrefix(): string
    {
        return 'sspAssetWearPartReorderForm';
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(static::FIELD_ASSET_REFERENCE, HiddenType::class, [
            'constraints' => [new NotBlank()],
        ]);
    }
}
