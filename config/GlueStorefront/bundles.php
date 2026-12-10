<?php

declare(strict_types = 1);

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Nelmio\CorsBundle\NelmioCorsBundle;
use Spryker\ApiPlatform\SprykerApiPlatformBundle;
use SprykerFeature\Glue\AgenticCommerce\AgenticCommerceBundle;
use Symfony\AI\McpBundle\McpBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

return [
    FrameworkBundle::class => ['all' => true],
    SecurityBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    SprykerApiPlatformBundle::class => ['all' => true],
    ApiPlatformBundle::class => ['all' => true],
    NelmioCorsBundle::class => ['all' => true],
    AgenticCommerceBundle::class => ['all' => true],
    McpBundle::class => ['all' => true],
];
