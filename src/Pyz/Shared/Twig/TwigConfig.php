<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Shared\Twig;

use Spryker\Shared\Twig\TwigConfig as SprykerTwigConfig;

class TwigConfig extends SprykerTwigConfig
{
    /**
     * @var string
     */
    protected const YVES_THEME_NAME = 'default';

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @return string
     */
    public function getYvesThemeName(): string
    {
        return static::YVES_THEME_NAME;
    }
}
