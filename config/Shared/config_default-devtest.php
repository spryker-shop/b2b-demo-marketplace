<?php

declare(strict_types = 1);

use Pyz\Shared\Queue\QueueConstants as PyzQueueConstants;
use Spryker\Client\Queue\Model\Adapter\InMemoryQueueAdapter;
use Spryker\Shared\Customer\CustomerConstants;
use Spryker\Shared\DummyPayment\DummyPaymentConfig;
use Spryker\Shared\Event\EventConstants;
use Spryker\Shared\Oms\OmsConstants;
use Spryker\Shared\Queue\QueueConfig;
use Spryker\Shared\Queue\QueueConstants;
use Spryker\Shared\Sales\SalesConstants;
use Spryker\Shared\User\UserConstants;
use Spryker\Zed\Propel\PropelConfig;
use SprykerFeature\Shared\SelfServicePortal\SelfServicePortalConstants;

require 'common/config_oauth.php';
// The dummy payment methods and their state machines, as every other non-production environment
// loads them. Without it no payment method maps to a process and order placement cannot run.
require 'common/config_oms-development.php';

// The shared API Platform checkout tests (spryker/api-platform-tests) pay with the DummyPayment
// invoice, the payment method every demoshop ships. The marketplace pays with its own dummy method,
// so this environment also maps that invoice to the DummyPayment01 process the shop ships.
$config[OmsConstants::ACTIVE_PROCESSES] = array_merge(['DummyPayment01'], $config[OmsConstants::ACTIVE_PROCESSES]);
$config[SalesConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING] = array_replace(
    $config[SalesConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING],
    [DummyPaymentConfig::PAYMENT_METHOD_INVOICE => 'DummyPayment01'],
);
$config[SelfServicePortalConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING] = $config[SalesConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING];

// Test-only: bcrypt at its minimum cost. Never copy into a production-facing environment config.
$config[CustomerConstants::PASSWORD_HASH_COST] = 4;
$config[UserConstants::PASSWORD_HASH_COST] = 4;

// The SQLite host lane runs without a broker, so every queue routes to the in-memory adapter and
// the EventBehavior post-run hook of setup:init-db / data:import enqueues instead of failing to
// resolve a default broker connection. Only this environment ever selects the SQLite engine, which
// is why the branch lives here rather than in the production configuration.
if (getenv('SPRYKER_DB_ENGINE') === PropelConfig::DB_ENGINE_SQLITE) {
    $config[PyzQueueConstants::ENABLE_IN_MEMORY_DEVELOPMENT_QUEUE] = true;

    // $config is an ArrayObject, so a nested offset cannot be assigned in place.
    $queueAdapterConfiguration = $config[QueueConstants::QUEUE_ADAPTER_CONFIGURATION];
    $queueAdapterConfiguration[EventConstants::EVENT_QUEUE][QueueConfig::CONFIG_QUEUE_ADAPTER] = InMemoryQueueAdapter::class;
    $config[QueueConstants::QUEUE_ADAPTER_CONFIGURATION] = $queueAdapterConfiguration;

    $defaultQueueAdapterConfiguration = $config[QueueConstants::QUEUE_ADAPTER_CONFIGURATION_DEFAULT];
    $defaultQueueAdapterConfiguration[QueueConfig::CONFIG_QUEUE_ADAPTER] = InMemoryQueueAdapter::class;
    $config[QueueConstants::QUEUE_ADAPTER_CONFIGURATION_DEFAULT] = $defaultQueueAdapterConfiguration;
}
