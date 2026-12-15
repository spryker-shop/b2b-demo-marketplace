<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Glue\GlueStorefrontApiApplication\DependencyInjection;

use Closure;
use Spryker\Shared\Config\Config;
use Spryker\Shared\GlueApplication\GlueApplicationConstants;
use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;

/**
 * Resolves `%env(glue_application_domain:GLUE_APPLICATION_DOMAIN)%` when the container is used, not when it is compiled.
 */
class GlueApplicationDomainEnvVarProcessor implements EnvVarProcessorInterface
{
    public const string PREFIX = 'glue_application_domain';

    /**
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function getEnv(string $prefix, string $name, Closure $getEnv): string
    {
        return rtrim((string)Config::get(GlueApplicationConstants::GLUE_APPLICATION_DOMAIN, ''), '/');
    }

    /**
     * @return array<string, string>
     */
    public static function getProvidedTypes(): array
    {
        return [static::PREFIX => 'string'];
    }
}
