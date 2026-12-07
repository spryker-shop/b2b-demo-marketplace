<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\SspAssetWearPart\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

class SspAssetWearPartRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    /**
     * @var string
     */
    public const ROUTE_NAME_SSP_WEAR_PARTS_REORDER = 'ssp-wear-parts/reorder';

    /**
     * {@inheritDoc}
     * - Adds the POST route that puts the due wear parts of an SSP asset into the cart.
     *
     * @api
     *
     * @param \Spryker\Yves\Router\Route\RouteCollection $routeCollection
     *
     * @return \Spryker\Yves\Router\Route\RouteCollection
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildPostRoute('/ssp-wear-parts/reorder', 'SspAssetWearPart', 'Reorder', 'indexAction');
        $routeCollection->add(static::ROUTE_NAME_SSP_WEAR_PARTS_REORDER, $route);

        return $routeCollection;
    }
}
