<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\Helper;

use Closure;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\OAuth2ClientInterface;

/**
 * The parent constructor is not called: every public method answers from the delegate, or from the registry of the
 * Glue Backend kernel when no delegate is set.
 */
class SwappableKnpuClientRegistry extends ClientRegistry
{
    protected ?ClientRegistry $delegate = null;

    /**
     * @param \Closure(): \KnpU\OAuth2ClientBundle\Client\ClientRegistry $kernelClientRegistryProvider
     */
    public function __construct(protected Closure $kernelClientRegistryProvider)
    {
    }

    public function setDelegate(?ClientRegistry $delegate): void
    {
        $this->delegate = $delegate;
    }

    /**
     * @param string $key
     */
    public function getClient($key): OAuth2ClientInterface // phpcs:ignore SprykerStrict.TypeHints.ParameterTypeHint.MissingNativeTypeHint
    {
        return $this->resolveClientRegistry()->getClient($key);
    }

    /**
     * @return array<string>
     */
    public function getEnabledClientKeys(): array
    {
        return $this->resolveClientRegistry()->getEnabledClientKeys();
    }

    protected function resolveClientRegistry(): ClientRegistry
    {
        return $this->delegate ?? ($this->kernelClientRegistryProvider)();
    }
}
