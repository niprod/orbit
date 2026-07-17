<?php
declare(strict_types=1);

use function Cake\Core\env;

/*
 * Production configuration for orbit.0xcafe.fr.
 *
 * This file is versioned because the hosting deployment is Git-only and does
 * not provide a secret store. The repository must remain private. Rotate the
 * database password and Security.salt immediately if repository access changes.
 */
return [
    'debug' => false,
    'App' => [
        'fullBaseUrl' => env('APP_FULL_BASE_URL', 'https://orbit.0xcafe.fr'),
    ],
    'Session' => [
        'ini' => [
            'session.cookie_secure' => true,
        ],
    ],
    'Security' => [
        'salt' => '7e39dd8ae7e6e71f9ff4cb3dc1b7d8f1fead4c87a2ebc0a45935d616ee94bcd8',
    ],
    'Datasources' => [
        'default' => [
            'host' => 'ndmsfrforbit.mysql.db',
            'port' => '3306',
            'username' => 'ndmsfrforbit',
            'password' => 'E3ymbd1inVYaXwG9',
            'database' => 'ndmsfrforbit',
        ],
    ],
];
