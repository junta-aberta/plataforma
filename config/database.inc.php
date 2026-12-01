<?php
/**
 * Ligações à base de dados (MySQL/MariaDB).
 *
 * - development: base local (DB_DEV_*).
 * - test: base local de testes (DB_TEST_NAME, tem de acabar em _test).
 * - default: produção (DB_*), só com APP_ENV=production.
 *
 * Fora de produção, uma ligação a um host que não seja local recusa arrancar.
 *
 * @license EUPL-1.2
 */

namespace App\Config;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use RuntimeException;

    $isProduction = env('APP_ENV') === 'production';

    $localDatabase = [
        'driver' => 'pdo_mysql',
        'host' => env('DB_DEV_HOST', 'localhost'),
        'port' => (int)(env('DB_DEV_PORT') ?: 3306),
        'dbname' => env('DB_DEV_NAME'),
        'user' => env('DB_DEV_USER'),
        'password' => env('DB_DEV_PASSWORD'),
        'tableprefix' => '',
        'charset' => 'utf8mb4',
    ];

    $connections = [
        'development' => $localDatabase,
        'test' => ['dbname' => env('DB_TEST_NAME')] + $localDatabase,
        'default' => $isProduction ? [
            'driver' => 'pdo_mysql',
            'host' => env('DB_HOST'),
            'port' => (int)(env('DB_PORT') ?: 3306),
            'dbname' => env('DB_NAME'),
            'user' => env('DB_USER'),
            'password' => env('DB_PASSWORD'),
            'tableprefix' => '',
            'charset' => 'utf8mb4',
        ] : $localDatabase,
    ];

    if (!$isProduction) {
        foreach ($connections as $connectionName => $connectionConfig) {
            $host = strtolower(trim((string)$connectionConfig['host']));
            if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                throw new RuntimeException(sprintf(
                    'A ligação "%s" aponta para "%s", que não é local, e APP_ENV não é production.',
                    $connectionName,
                    $host
                ));
            }
        }
    }

    foreach ($connections as $connectionName => $connectionConfig) {
        ConnectionManager::config($connectionName, $connectionConfig);
    }

    if (Configure::read('Database.config') === null) {
        Configure::write('Database.config', $isProduction ? 'default' : 'development');
    }

    unset($isProduction, $localDatabase, $connections, $connectionName, $connectionConfig, $host);
