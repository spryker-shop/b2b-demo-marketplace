<?php

declare(strict_types = 1);

use Monolog\Logger;
use Spryker\Service\FlysystemLocalFileSystem\Plugin\Flysystem\LocalFilesystemBuilderPlugin;
use Spryker\Shared\AppCatalogGui\AppCatalogGuiConstants;
use Spryker\Shared\Application\ApplicationConstants;
use Spryker\Shared\Customer\CustomerConstants;
use Spryker\Shared\DocumentationGeneratorRestApi\DocumentationGeneratorRestApiConstants;
use Spryker\Shared\ErrorHandler\ErrorHandlerConstants;
use Spryker\Shared\ErrorHandler\ErrorRenderer\ApiDebugErrorRenderer;
use Spryker\Shared\ErrorHandler\ErrorRenderer\ApiErrorRenderer;
use Spryker\Shared\ErrorHandler\ErrorRenderer\WebExceptionErrorRenderer;
use Spryker\Shared\ErrorHandler\ErrorRenderer\WebHtmlErrorRenderer;
use Spryker\Shared\Event\EventConstants;
use Spryker\Shared\FileSystem\FileSystemConstants;
use Spryker\Shared\Flysystem\FlysystemConstants;
use Spryker\Shared\GlueApplication\GlueApplicationConstants;
use Spryker\Shared\GlueBackendApiApplication\GlueBackendApiApplicationConstants;
use Spryker\Shared\GlueJsonApiConvention\GlueJsonApiConventionConstants;
use Spryker\Shared\GlueStorefrontApiApplication\GlueStorefrontApiApplicationConstants;
use Spryker\Shared\Kernel\KernelConstants;
use Spryker\Shared\Log\LogConstants;
use Spryker\Shared\MerchantPortalApplication\MerchantPortalConstants;
use Spryker\Shared\MerchantRelationRequest\MerchantRelationRequestConstants;
use Spryker\Shared\MerchantRelationship\MerchantRelationshipConstants;
use Spryker\Shared\Newsletter\NewsletterConstants;
use Spryker\Shared\OauthClient\OauthClientConstants;
use Spryker\Shared\ProductManagement\ProductManagementConstants;
use Spryker\Shared\Propel\PropelConstants;
use Spryker\Shared\PropelOrm\PropelOrmConstants;
use Spryker\Shared\Queue\QueueConfig;
use Spryker\Shared\Queue\QueueConstants;
use Spryker\Shared\Redis\RedisConstants;
use Spryker\Shared\Router\RouterConstants;
use Spryker\Shared\SecurityGui\SecurityGuiConstants;
use Spryker\Shared\SecurityMerchantPortalGui\SecurityMerchantPortalGuiConstants;
use Spryker\Shared\Session\SessionConstants;
use Spryker\Shared\Testify\TestifyConstants;
use Spryker\Shared\WebProfiler\WebProfilerConstants;
use Spryker\Shared\ZedRequest\ZedRequestConstants;
use Spryker\Zed\OauthDummy\OauthDummyConfig;
use SprykerFeature\Shared\AgenticCommerce\AgenticCommerceConstants;
use SprykerFeature\Shared\SelfServicePortal\SelfServicePortalConstants;
use SprykerShop\Shared\CalculationPage\CalculationPageConstants;
use SprykerShop\Shared\ContentNavigationWidget\ContentNavigationWidgetConstants;
use SprykerShop\Shared\CustomerPage\CustomerPageConstants;
use SprykerShop\Shared\ErrorPage\ErrorPageConstants;
use SprykerShop\Shared\ShopApplication\ShopApplicationConstants;
use SprykerShop\Shared\ShopUi\ShopUiConstants;
use SprykerShop\Shared\WebProfilerWidget\WebProfilerWidgetConstants;

// ############################################################################
// ############################## DEVELOPMENT CONFIGURATION ###################
// ############################################################################

// ----------------------------------------------------------------------------
// ------------------------------ CODEBASE ------------------------------------
// ----------------------------------------------------------------------------

// >>> Debug
$debug = (bool)getenv('SPRYKER_DEBUG_ENABLED');
$testing = (bool)getenv('SPRYKER_TESTING_ENABLED');

$config[KernelConstants::RESOLVABLE_CLASS_NAMES_CACHE_ENABLED] = !$testing;
$config[KernelConstants::RESOLVED_INSTANCE_CACHE_ENABLED] = !$testing;

$config[ApplicationConstants::ENABLE_APPLICATION_DEBUG]
    = $config[ShopApplicationConstants::ENABLE_APPLICATION_DEBUG]
    = $debug;

$config[PropelConstants::PROPEL_DEBUG] = $debug;
$config[CalculationPageConstants::ENABLE_CART_DEBUG] = $debug;
$config[ErrorPageConstants::ENABLE_ERROR_404_STACK_TRACE] = $debug;
$config[ShopUiConstants::IS_MEMOIZED_INCLUDE_DEBUG_HEADER_ENABLED] = $debug;
$config[GlueApplicationConstants::GLUE_APPLICATION_REST_DEBUG] = $debug;
$config[GlueApplicationConstants::ENABLE_APPLICATION_DEBUG]
    = $config[GlueBackendApiApplicationConstants::ENABLE_APPLICATION_DEBUG]
    = $config[GlueStorefrontApiApplicationConstants::ENABLE_APPLICATION_DEBUG]
    = $debug;

// >>> Dev tools

if (interface_exists(WebProfilerConstants::class, true)) {
    $config[WebProfilerConstants::IS_WEB_PROFILER_ENABLED]
        = $config[WebProfilerWidgetConstants::IS_WEB_PROFILER_ENABLED]
        = $debug;
}
$config[KernelConstants::ENABLE_CONTAINER_OVERRIDING] = $testing;
$config[DocumentationGeneratorRestApiConstants::ENABLE_REST_API_DOCUMENTATION_GENERATION] = true;

// >>> Error handler

$config[ErrorHandlerConstants::DISPLAY_ERRORS] = true;
$config[ErrorHandlerConstants::ERROR_RENDERER] = $debug ? WebExceptionErrorRenderer::class : WebHtmlErrorRenderer::class;
$config[ErrorHandlerConstants::API_ERROR_RENDERER] = $debug ? ApiDebugErrorRenderer::class : ApiErrorRenderer::class;
$config[ErrorHandlerConstants::IS_PRETTY_ERROR_HANDLER_ENABLED] = $debug;
$config[ErrorHandlerConstants::ERROR_LEVEL] = getenv('SPRYKER_DEBUG_DEPRECATIONS_ENABLED') ? E_ALL : $config[ErrorHandlerConstants::ERROR_LEVEL];

// ----------------------------------------------------------------------------
// ------------------------------ SERVICES ------------------------------------
// ----------------------------------------------------------------------------

// >>> STORAGE

$config[RedisConstants::REDIS_IS_DEV_MODE] = getenv('SPRYKER_REDIS_IS_DEV_MODE') !== false ? getenv('SPRYKER_REDIS_IS_DEV_MODE') : true;
$config[RedisConstants::REDIS_COMPRESSION_ENABLED] = getenv('SPRYKER_KEY_VALUE_COMPRESSING_ENABLED') ?: false;

// >>> QUEUE

$config[QueueConstants::QUEUE_ADAPTER_CONFIGURATION][EventConstants::EVENT_QUEUE][QueueConfig::CONFIG_MAX_WORKER_NUMBER] = 1;

// >>> LOGGER

$config[EventConstants::LOGGER_ACTIVE] = true;
$config[PropelOrmConstants::PROPEL_SHOW_EXTENDED_EXCEPTION] = true;
$config[LogConstants::LOG_LEVEL] = $debug ? Logger::INFO : Logger::DEBUG;

// >>> ZED REQUEST

$config[ZedRequestConstants::TRANSFER_DEBUG_SESSION_FORWARD_ENABLED] = $debug && filter_has_var(INPUT_COOKIE, 'XDEBUG_SESSION');
$config[ZedRequestConstants::SET_REPEAT_DATA] = $debug;

$isTestifyConstantsClassExists = class_exists(TestifyConstants::class);

if (!getenv('SPRYKER_SSL_ENABLE')) {
// ----------------------------------------------------------------------------
// ------------------------------ SECURITY ------------------------------------
// ----------------------------------------------------------------------------

    $config[SessionConstants::ZED_SSL_ENABLED]
        = $config[SessionConstants::YVES_SSL_ENABLED]
        = $config[RouterConstants::YVES_IS_SSL_ENABLED]
        = $config[RouterConstants::ZED_IS_SSL_ENABLED]
        = $config[CustomerPageConstants::YVES_IS_SSL_ENABLED]
        = $config[SecurityGuiConstants::ZED_IS_SSL_ENABLED]
        = $config[SecurityMerchantPortalGuiConstants::ZED_IS_SSL_ENABLED]
        = $config[ApplicationConstants::ZED_SSL_ENABLED]
        = $config[ApplicationConstants::YVES_SSL_ENABLED]
        = false;

// ----------------------------------------------------------------------------
// ------------------------------ BACKOFFICE ----------------------------------
// ----------------------------------------------------------------------------

    $backofficePort = (int)(getenv('SPRYKER_BE_PORT')) ?: 80;
    $config[ApplicationConstants::BASE_URL_ZED] = sprintf(
        'http://%s%s',
        getenv('SPRYKER_BE_HOST'),
        $backofficePort !== 80 ? ':' . $backofficePort : '',
    );

// ----------------------------------------------------------------------------
// ------------------------------ MERCHANT PORTAL -----------------------------
// ----------------------------------------------------------------------------

    $merchantPortalPort = (int)(getenv('SPRYKER_MP_PORT')) ?: 80;
    $config[MerchantPortalConstants::BASE_URL_MP] = sprintf(
        'http://%s%s',
        getenv('SPRYKER_MP_HOST'),
        $merchantPortalPort !== 80 ? ':' . $merchantPortalPort : '',
    );

// ----------------------------------------------------------------------------
// ------------------------------ FRONTEND ------------------------------------
// ----------------------------------------------------------------------------

    $yvesHost = getenv('SPRYKER_FE_HOST');
    $yvesPort = (int)(getenv('SPRYKER_FE_PORT')) ?: 80;
    $config[ApplicationConstants::BASE_URL_YVES]
        = $config[CustomerConstants::BASE_URL_YVES]
        = $config[ProductManagementConstants::BASE_URL_YVES]
        = $config[NewsletterConstants::BASE_URL_YVES]
        = $config[MerchantRelationshipConstants::BASE_URL_YVES]
        = $config[MerchantRelationRequestConstants::BASE_URL_YVES]
        = $config[SelfServicePortalConstants::BASE_URL_YVES]
        = sprintf(
            'http://%s%s',
            $yvesHost,
            $yvesPort !== 80 ? ':' . $yvesPort : '',
        );

// ----------------------------------------------------------------------------
// ------------------------------ API -----------------------------------------
// ----------------------------------------------------------------------------

    $glueHost = getenv('SPRYKER_API_HOST') ?: 'localhost';
    $gluePort = (int)(getenv('SPRYKER_API_PORT')) ?: 80;
    $config[GlueApplicationConstants::GLUE_APPLICATION_DOMAIN] = sprintf(
        'http://%s%s',
        $glueHost,
        $gluePort !== 80 ? ':' . $gluePort : '',
    );

    if ($isTestifyConstantsClassExists) {
        $config[TestifyConstants::GLUE_APPLICATION_DOMAIN] = $config[GlueApplicationConstants::GLUE_APPLICATION_DOMAIN];
    }

    $glueStorefrontPort = (int)(getenv('SPRYKER_GLUE_STOREFRONT_PORT')) ?: 80;
    $config[GlueJsonApiConventionConstants::GLUE_DOMAIN] = sprintf(
        'http://%s%s',
        getenv('SPRYKER_GLUE_STOREFRONT_HOST') ?: $glueHost,
        $glueStorefrontPort !== 80 ? ':' . $glueStorefrontPort : '',
    );
    $config[GlueStorefrontApiApplicationConstants::GLUE_STOREFRONT_API_BASE_URL] = $config[GlueJsonApiConventionConstants::GLUE_DOMAIN];
}

// ----------------------------------------------------------------------------
// ------------------------------ OMS -----------------------------------------
// ----------------------------------------------------------------------------

require 'common/config_oms-development.php';

// ----------------------------------------------------------------------------
// ------------------------------ OAUTH ---------------------------------------
// ----------------------------------------------------------------------------
$config[OauthClientConstants::OAUTH_PROVIDER_NAME_FOR_MESSAGE_BROKER] = OauthDummyConfig::PROVIDER_NAME;
$config[OauthClientConstants::OAUTH_PROVIDER_NAME_FOR_PAYMENT_AUTHORIZE] = OauthDummyConfig::PROVIDER_NAME;
$config[AppCatalogGuiConstants::OAUTH_PROVIDER_NAME] = OauthDummyConfig::PROVIDER_NAME;
$config[OauthClientConstants::OAUTH_PROVIDER_NAME_FOR_ACP] = OauthDummyConfig::PROVIDER_NAME;

// ----------------------------------------------------------------------------
// ------------------------------ Glue Backend API -------------------------------
// ----------------------------------------------------------------------------
$sprykerGlueBackendHost = getenv('SPRYKER_GLUE_BACKEND_HOST');
$sprykerGlueBackendPort = (int)(getenv('SPRYKER_GLUE_BACKEND_PORT')) ?: 80;
$config[GlueBackendApiApplicationConstants::GLUE_BACKEND_API_HOST] = $sprykerGlueBackendHost;
$config[GlueBackendApiApplicationConstants::PROJECT_NAMESPACES] = [
    'Pyz',
];

if ($isTestifyConstantsClassExists) {
    $config[TestifyConstants::GLUE_BACKEND_API_DOMAIN] = sprintf(
        'http://%s%s',
        $sprykerGlueBackendHost,
        $sprykerGlueBackendPort !== 80 ? ':' . $sprykerGlueBackendPort : '',
    );
}

// ----------------------------------------------------------------------------
// ------------------------------ Glue Storefront API -------------------------------
// ----------------------------------------------------------------------------
$sprykerGlueStorefrontHost = getenv('SPRYKER_GLUE_STOREFRONT_HOST') ?: getenv('SPRYKER_GLUE_STOREFRONT_HOST_' . (string)getenv('SPRYKER_CURRENT_REGION'));
$sprykerGlueStorefrontPort = (int)(getenv('SPRYKER_GLUE_STOREFRONT_PORT')) ?: 80;
$config[GlueStorefrontApiApplicationConstants::GLUE_STOREFRONT_API_HOST] = $sprykerGlueStorefrontHost;

if ($isTestifyConstantsClassExists) {
    $config[TestifyConstants::GLUE_STOREFRONT_API_DOMAIN] = $config[GlueApplicationConstants::GLUE_APPLICATION_DOMAIN] ?? sprintf(
        'http://%s%s',
        $sprykerGlueStorefrontHost,
        $sprykerGlueStorefrontPort !== 80 ? ':' . $sprykerGlueStorefrontPort : '',
    );
}

// ----------------------------------------------------------------------------
// ------------------------------ AgenticCommerce ----------------------
// ----------------------------------------------------------------------------
// Every application must use the same Glue and Yves address, but nginx passes each host only to its own application.
// SPRYKER_GLUE_HOST_<region> and SPRYKER_YVES_HOST_<region> from the deploy file's image environment are set in every container.
$agenticCommerceRegion = (string)getenv('SPRYKER_CURRENT_REGION');
$agenticCommerceGlueHost = getenv('SPRYKER_GLUE_HOST_' . $agenticCommerceRegion);
$agenticCommerceYvesHost = getenv('SPRYKER_YVES_HOST_' . $agenticCommerceRegion);
$agenticCommerceHostPattern = '#^(https?://)[^/:]*#';
$agenticCommerceIssuer = rtrim((string)($config[GlueApplicationConstants::GLUE_APPLICATION_DOMAIN] ?? ''), '/');
if ($agenticCommerceGlueHost) {
    $agenticCommerceIssuer = (string)preg_replace($agenticCommerceHostPattern, '${1}' . $agenticCommerceGlueHost, $agenticCommerceIssuer);
}
$agenticCommerceYvesBaseUrl = (string)$config[ApplicationConstants::BASE_URL_YVES];
if ($agenticCommerceYvesHost) {
    $agenticCommerceYvesBaseUrl = (string)preg_replace($agenticCommerceHostPattern, '${1}' . $agenticCommerceYvesHost, $agenticCommerceYvesBaseUrl);
}
$config[AgenticCommerceConstants::ISSUER] = $agenticCommerceIssuer;
$config[AgenticCommerceConstants::MCP_RESOURCE_URI] = $agenticCommerceIssuer !== '' ? $agenticCommerceIssuer . '/mcp' : '';
$config[AgenticCommerceConstants::AUTHORIZATION_ENDPOINT] = $agenticCommerceYvesBaseUrl . '/connect/authorize';
// The cart hand-off link is built from the Yves base URL. Applications other than Yves do not get SPRYKER_FE_HOST.
if ($agenticCommerceYvesHost && !getenv('SPRYKER_FE_HOST')) {
    $config[ApplicationConstants::BASE_URL_YVES] = $agenticCommerceYvesBaseUrl;
}
if (getenv('SPRYKER_AGENTIC_COMMERCE_DEV_ENVIRONMENT')) {
    $config[AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY] = $config[AgenticCommerceConstants::REFRESH_TOKEN_ENCRYPTION_KEY] ?: 'pwLEsrK3KLVow4Lo9wT72cRyjMZmWGPJTZhxH3rB/R0=';
    $config[AgenticCommerceConstants::CLIENT_ID_METADATA_DOCUMENT_ENABLED] = true;
    $config[AgenticCommerceConstants::DYNAMIC_CLIENT_REGISTRATION_ENABLED] = true;
}

// >>> FILESYSTEM
if (!getenv('SPRYKER_S3_MERCHANT_PRODUCT_DATA_IMPORT_FILES_BUCKET')) {
    $config[FileSystemConstants::FILESYSTEM_SERVICE]['merchant-product-data-import-files'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/merchant-product-data-import-files',
    ];

    $config[FileSystemConstants::FILESYSTEM_SERVICE]['merchant-product-offer-data-import-files'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/merchant-product-offer-data-import-files',
    ];
}

if (!getenv('SPRYKER_S3_PEM_IMPORT_BUCKET')) {
      $config[FileSystemConstants::FILESYSTEM_SERVICE]['data-exchange-imports'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/data-exchange-imports',
      ];
}

if (!getenv('SPRYKER_S3_PEM_EXPORT_BUCKET')) {
      $config[FileSystemConstants::FILESYSTEM_SERVICE]['data-exchange-exports'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/data-exchange-exports',
      ];
}

if (!getenv('SPRYKER_S3_SSP_ASSET_IMAGES_BUCKET')) {
    $config[FileSystemConstants::FILESYSTEM_SERVICE]['ssp-inquiry'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/ssp-inquiry',
    ];

    $config[FileSystemConstants::FILESYSTEM_SERVICE]['ssp-files'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/ssp-files',
    ];

    $config[FileSystemConstants::FILESYSTEM_SERVICE]['ssp-asset-image'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/ssp-asset-image',
    ];

    $config[FileSystemConstants::FILESYSTEM_SERVICE]['ssp-model-image'] = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => '/data',
        'path' => '/data/ssp-model-image',
    ];
}

if (!getenv('SPRYKER_S3_PUBLIC_ASSETS_BUCKET')) {
    $publicUrl = sprintf(
        '%s%s',
        $config[ApplicationConstants::BASE_URL_YVES],
        '/assets/static/images',
    );

    $localMediaFileSystemConfig = [
        'sprykerAdapterClass' => LocalFilesystemBuilderPlugin::class,
        'root' => APPLICATION_ROOT_DIR . '/public/Yves/assets/static/images',
        'path' => '',
    ];

    $config[FileSystemConstants::FILESYSTEM_SERVICE]['backoffice-media'] = $localMediaFileSystemConfig;
    $config[FileSystemConstants::FILESYSTEM_SERVICE]['storefront-media'] = $localMediaFileSystemConfig;
    $config[FileSystemConstants::FILESYSTEM_SERVICE]['merchant-portal-media'] = $localMediaFileSystemConfig;
    $config[FlysystemConstants::FLYSYSTEM_OPTIONS] = [
        'public_url' => $publicUrl,
    ];
}

$config[ContentNavigationWidgetConstants::NAVIGATION_REVALIDATION_TIME_IN_SECONDS] = 300;//5 min for local development
$config[ShopUiConstants::IS_QA_ATTRIBUTES_ENABLED] = true;
