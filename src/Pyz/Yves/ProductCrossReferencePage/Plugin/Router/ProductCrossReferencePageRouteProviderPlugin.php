<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ProductCrossReferencePage\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

class ProductCrossReferencePageRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    /**
     * @var string
     */
    public const ROUTE_NAME_CROSS_REFERENCE = 'cross-reference';

    /**
     * @var string
     */
    public const ROUTE_NAME_CROSS_REFERENCE_ADD_TO_CART = 'cross-reference/add-to-cart';

    /**
     * {@inheritDoc}
     * - Adds the route `/cross-reference` (search form and result, GET and POST).
     * - Adds the route `/cross-reference/add-to-cart` (POST only).
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $routeCollection = $this->addCrossReferenceRoute($routeCollection);
        $routeCollection = $this->addCrossReferenceAddToCartRoute($routeCollection);

        return $routeCollection;
    }

    protected function addCrossReferenceRoute(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildRoute('/cross-reference', 'ProductCrossReferencePage', 'CrossReference', 'indexAction');
        $route = $route->setMethods(['GET', 'POST']);
        $routeCollection->add(static::ROUTE_NAME_CROSS_REFERENCE, $route);

        return $routeCollection;
    }

    protected function addCrossReferenceAddToCartRoute(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildPostRoute('/cross-reference/add-to-cart', 'ProductCrossReferencePage', 'CrossReference', 'addToCartAction');
        $routeCollection->add(static::ROUTE_NAME_CROSS_REFERENCE_ADD_TO_CART, $route);

        return $routeCollection;
    }
}
