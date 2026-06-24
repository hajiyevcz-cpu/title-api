<?php

return [
    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [
        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix'   => '',
        ],

        'mysql' => [
            'driver'         => 'mysql',
            'host'           => env('DB_HOST', '127.0.0.1'),
            'port'           => env('DB_PORT', '3306'),
            'database'       => env('DB_DATABASE', 'tile'),
            'username'       => env('DB_USERNAME', 'tile'),
            'password'       => env('DB_PASSWORD', ''),
            'charset'        => 'utf8mb4',
            'collation'      => 'utf8mb4_unicode_ci',
            'prefix'         => '',
            'strict'         => false,
            'engine'         => null,
            'options'        => [],
        ],

        'manticore' => [
            'driver'   => 'mysql',
            'host'     => env('MANTICORE_HOST', '127.0.0.1'),
            'port'     => env('MANTICORE_PORT', '9306'),
            'database' => '',
            'username' => '',
            'password' => '',
            'charset'  => 'utf8',
            'prefix'   => '',
            'strict'   => false,
            'options'  => [],
        ],
    ],

    'migrations' => 'migrations',
];
