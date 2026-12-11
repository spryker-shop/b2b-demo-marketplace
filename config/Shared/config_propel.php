<?php

declare(strict_types = 1);

use Spryker\Shared\Propel\PropelConstants;
use Spryker\Zed\Propel\PropelConfig;
use Spryker\Zed\PropelOrm\Business\Builder\ExtensionObjectBuilder;
use Spryker\Zed\PropelOrm\Business\Builder\ExtensionQueryBuilder;
use Spryker\Zed\PropelOrm\Business\Builder\ObjectBuilder;
use Spryker\Zed\PropelOrm\Business\Builder\QueryBuilder;

$placeholder = '%s:host=%s;port=%d;dbname=%s';

// SQLite has no host/port — the database value is the file path.
if ($config[PropelConstants::ZED_DB_ENGINE] === PropelConfig::DB_ENGINE_SQLITE) {
    $dsn = 'sqlite:' . $config[PropelConstants::ZED_DB_DATABASE];
} else {
    $dsn = sprintf(
        $placeholder,
        $config[PropelConstants::ZED_DB_ENGINE],
        $config[PropelConstants::ZED_DB_HOST],
        $config[PropelConstants::ZED_DB_PORT],
        $config[PropelConstants::ZED_DB_DATABASE],
    );
}

$settings = [
    PropelConfig::DB_ENGINE_PGSQL => [],
    PropelConfig::DB_ENGINE_MYSQL => [
        'charset' => 'utf8',
        'queries' => [
            'utf8' => 'SET NAMES utf8 COLLATE utf8_unicode_ci, COLLATION_CONNECTION = utf8_unicode_ci, COLLATION_DATABASE = utf8_unicode_ci, COLLATION_SERVER = utf8_unicode_ci',
            'snapshot_isolation' => 'SET SESSION innodb_snapshot_isolation = OFF',
        ],
    ],
    PropelConfig::DB_ENGINE_SQLITE => [
        'queries' => [
            // Throwaway test databases trade durability for speed: no fsync per commit
            // (macOS F_FULLFSYNC makes those pathologically slow) and an in-memory journal.
            'synchronous' => 'PRAGMA synchronous = OFF',
            'journal_mode' => 'PRAGMA journal_mode = MEMORY',
            // Parity with MySQL/PostgreSQL — SQLite leaves FK enforcement off by default.
            'foreign_keys' => 'PRAGMA foreign_keys = ON',
        ],
    ],
];

$slaves = [];
foreach ($config[PropelConstants::ZED_DB_REPLICAS] ?? [] as $slaveData) {
    $slaves[] = [
        'dsn' => sprintf(
            $placeholder,
            $config[PropelConstants::ZED_DB_ENGINE],
            $slaveData[PropelConstants::ZED_DB_HOST],
            $slaveData[PropelConstants::ZED_DB_PORT],
            $config[PropelConstants::ZED_DB_DATABASE],
        ),
        'user' => $config[PropelConstants::ZED_DB_USERNAME],
        'password' => $config[PropelConstants::ZED_DB_PASSWORD],
        'settings' => $settings[$config[PropelConstants::ZED_DB_ENGINE]],
    ];
}

$connections = [
    PropelConfig::DB_ENGINE_PGSQL => [
        'adapter' => PropelConfig::DB_ENGINE_PGSQL,
        'dsn' => $dsn,
        'user' => $config[PropelConstants::ZED_DB_USERNAME],
        'password' => $config[PropelConstants::ZED_DB_PASSWORD],
        'slaves' => $slaves,
        'settings' => $settings[PropelConfig::DB_ENGINE_PGSQL],
    ],
    PropelConfig::DB_ENGINE_MYSQL => [
        'adapter' => PropelConfig::DB_ENGINE_MYSQL,
        'dsn' => $dsn,
        'user' => $config[PropelConstants::ZED_DB_USERNAME],
        'password' => $config[PropelConstants::ZED_DB_PASSWORD],
        'slaves' => $slaves,
        'settings' => $settings[PropelConfig::DB_ENGINE_MYSQL],
    ],
    // Only the SQLite host lane of the API Platform tests (APPLICATION_ENV=devtest) selects it.
    PropelConfig::DB_ENGINE_SQLITE => [
        'adapter' => PropelConfig::DB_ENGINE_SQLITE,
        'dsn' => $dsn,
        'user' => '',
        'password' => '',
        'settings' => $settings[PropelConfig::DB_ENGINE_SQLITE],
    ],
];

$config[PropelConstants::PROPEL] = [
    'database' => [
        'connections' => [],
    ],
    'runtime' => [
        'defaultConnection' => 'default',
        'connections' => ['default', 'zed'],
    ],
    'generator' => [
        'defaultConnection' => 'default',
        'connections' => ['default', 'zed'],
        'objectModel' => [
            'defaultKeyType' => 'fieldName',
            'builders' => [
                // If you need full entity logging on Create/Update/Delete, then switch to
                // Spryker\Zed\PropelOrm\Business\Builder\ObjectBuilderWithLogger instead.
                'object' => ObjectBuilder::class,
                'objectstub' => ExtensionObjectBuilder::class,
                'query' => QueryBuilder::class,
                'querystub' => ExtensionQueryBuilder::class,
            ],
        ],
    ],
    'paths' => [
        'phpDir' => APPLICATION_ROOT_DIR,
        'sqlDir' => APPLICATION_ROOT_DIR . '/src/Orm/Propel/Sql',
        'migrationDir' => APPLICATION_ROOT_DIR . '/src/Orm/Propel/Migration_' . $config[PropelConstants::ZED_DB_ENGINE],
        'schemaDir' => APPLICATION_ROOT_DIR . '/src/Orm/Propel/Schema',
    ],
];

$ENGINE = $config[PropelConstants::ZED_DB_ENGINE];
$config[PropelConstants::PROPEL]['database']['connections']['default'] = $connections[$ENGINE];
$config[PropelConstants::PROPEL]['database']['connections']['zed'] = $connections[$ENGINE];
