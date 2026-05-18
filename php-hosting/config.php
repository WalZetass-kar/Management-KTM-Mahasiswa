<?php

$mysqlSocket = '/opt/lampp/var/mysql/mysql.sock';

return [
    'app_name' => 'Management KTM Mahasiswa',
    'hosting_provider' => 'DomaiNesia',
    'base_url' => '',
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'socket' => file_exists($mysqlSocket) ? $mysqlSocket : '',
        'name' => 'management_ktm_mahasiswa',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
];
