<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Yves\ApplicationAdvisor\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

class ApplicationAdvisorRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    public const string ROUTE_NAME_APPLICATION_ADVISOR = 'application-advisor';

    /**
     * {@inheritDoc}
     * - Adds the route `/application-advisor` (chat page, GET and POST).
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $route = $this->buildRoute('/application-advisor', 'ApplicationAdvisor', 'ApplicationAdvisor', 'indexAction');
        $route = $route->setMethods(['GET', 'POST']);
        $routeCollection->add(static::ROUTE_NAME_APPLICATION_ADVISOR, $route);

        return $routeCollection;
    }
}
