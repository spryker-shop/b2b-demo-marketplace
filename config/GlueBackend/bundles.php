<?php

declare(strict_types = 1);

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use KnpU\OAuth2ClientBundle\KnpUOAuth2ClientBundle;
use Spryker\ApiPlatform\SprykerApiPlatformBundle;
use Spryker\KernelFeature\SprykerKernelFeatureBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

return [
    FrameworkBundle::class => ['all' => true],
    SecurityBundle::class => ['all' => true],
    KnpUOAuth2ClientBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    ApiPlatformBundle::class => ['all' => true],
    SprykerApiPlatformBundle::class => ['all' => true],
    SprykerKernelFeatureBundle::class => ['all' => true],
];
