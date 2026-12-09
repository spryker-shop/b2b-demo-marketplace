<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Glue\OauthBackendApi\BackendApi\Integration;

use Codeception\Test\Unit;
use Symfony\Component\Yaml\Yaml;

/**
 * One frontend flow serves both APIs, so the Backend identity provider resources keep the fields, the validation
 * rules and the error codes of the Storefront ones; only the company user of the Storefront token is left out.
 * Reads the files of two modules, so it lives in the project lane.
 *
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group Integration
 * @group IdentityProviderContractParityBackendApiTest
 * Add your own group annotations below this line
 */
class IdentityProviderContractParityBackendApiTest extends Unit
{
    protected const string STOREFRONT_RESOURCE_DIRECTORY = '/vendor/spryker/auth-rest-api/resources/api/storefront/';

    protected const string BACKEND_RESOURCE_DIRECTORY = '/vendor/spryker/oauth-backend-api/resources/api/backend/';

    protected const string STOREFRONT_ONLY_PROPERTY = 'idCompanyUser';

    /**
     * @var list<string>
     */
    protected const array CONTRACT_PROPERTY_KEYS = ['type', 'identifier', 'syntheticIdentifier', 'readable', 'writable', 'required', 'responseOptional'];

    /**
     * @return array<string, array{string}>
     */
    public static function resourceFileDataProvider(): array
    {
        return [
            'identity-providers' => ['identity-providers.resource.yml'],
            'identity-provider-authorization-requests' => ['identity-provider-authorization-requests.resource.yml'],
            'identity-provider-access-tokens' => ['identity-provider-access-tokens.resource.yml'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validationFileDataProvider(): array
    {
        return [
            'identity-provider-authorization-requests' => ['identity-provider-authorization-requests.validation.yml'],
            'identity-provider-access-tokens' => ['identity-provider-access-tokens.validation.yml'],
        ];
    }

    /**
     * @dataProvider resourceFileDataProvider
     */
    public function testGivenTheStorefrontResourceWhenComparingTheBackendResourceThenTheFieldsAndErrorCodesAreTheSame(string $fileName): void
    {
        // Arrange
        $storefrontResource = $this->readYaml(static::STOREFRONT_RESOURCE_DIRECTORY . $fileName)['resource'];
        $backendResource = $this->readYaml(static::BACKEND_RESOURCE_DIRECTORY . $fileName)['resource'];
        unset($storefrontResource['properties'][static::STOREFRONT_ONLY_PROPERTY]);

        // Act
        $storefrontContract = $this->extractContract($storefrontResource);
        $backendContract = $this->extractContract($backendResource);

        // Assert
        $this->assertSame($storefrontContract, $backendContract);
    }

    /**
     * @dataProvider validationFileDataProvider
     */
    public function testGivenTheStorefrontValidationWhenComparingTheBackendValidationThenTheRulesAreTheSame(string $fileName): void
    {
        // Act
        $storefrontValidation = $this->readYaml(static::STOREFRONT_RESOURCE_DIRECTORY . $fileName);
        $backendValidation = $this->readYaml(static::BACKEND_RESOURCE_DIRECTORY . $fileName);

        // Assert
        $this->assertSame($storefrontValidation, $backendValidation);
    }

    /**
     * @param array<string, mixed> $resource
     *
     * @return array<string, mixed>
     */
    protected function extractContract(array $resource): array
    {
        $contract = [
            'shortName' => $resource['shortName'],
            'paginationEnabled' => $resource['paginationEnabled'] ?? null,
            'operations' => [],
            'properties' => [],
        ];

        foreach ($resource['operations'] as $operation) {
            $contract['operations'][$operation['type'] . ' ' . $operation['uriTemplate']] = $this->extractErrorCodes($operation);
        }

        foreach ($resource['properties'] as $propertyName => $property) {
            $contract['properties'][$propertyName] = array_intersect_key($property, array_flip(static::CONTRACT_PROPERTY_KEYS));
        }

        ksort($contract['properties']);

        return $contract;
    }

    /**
     * @param array<string, mixed> $operation
     *
     * @return array<int, list<string>>
     */
    protected function extractErrorCodes(array $operation): array
    {
        $errorCodes = [];

        foreach ($operation['openapiContext']['responses'] ?? [] as $status => $response) {
            $errorCodes[(int)$status] = array_column($response['codes'] ?? [], 'code');
        }

        return $errorCodes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function readYaml(string $relativePath): array
    {
        $path = APPLICATION_ROOT_DIR . $relativePath;
        $this->assertFileExists($path);

        return Yaml::parseFile($path);
    }
}
