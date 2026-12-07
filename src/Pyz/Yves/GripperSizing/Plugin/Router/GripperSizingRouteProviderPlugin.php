<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\GripperSizing\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

class GripperSizingRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    public const string ROUTE_NAME_GRIPPER_SIZING = 'gripper-sizing';

    public const string ROUTE_NAME_GRIPPER_SIZING_ADD_TO_CART = 'gripper-sizing/add-to-cart';

    /**
     * {@inheritDoc}
     * - Adds the route `/gripper-sizing` (form and result, GET and POST).
     * - Adds the route `/gripper-sizing/add-to-cart` (POST only).
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildRoute('/gripper-sizing', 'GripperSizing', 'GripperSizing', 'indexAction');
        $route = $route->setMethods(['GET', 'POST']);
        $routeCollection->add(static::ROUTE_NAME_GRIPPER_SIZING, $route);

        $route = $this->buildPostRoute('/gripper-sizing/add-to-cart', 'GripperSizing', 'GripperSizing', 'addToCartAction');
        $routeCollection->add(static::ROUTE_NAME_GRIPPER_SIZING_ADD_TO_CART, $route);

        return $routeCollection;
    }
}
