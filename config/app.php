<?php
declare(strict_types=1);

return [
    'app_name' => 'Redmine',
    'version' => '7.0.3',
    'php_port_version' => '7.0.3-php8',
    'default_language' => 'ja',
    'timezone' => 'Asia/Tokyo',
    'db_path' => dirname(__DIR__) . '/db/redmine.sqlite3',
    'files_path' => dirname(__DIR__) . '/files',
    'log_path' => dirname(__DIR__) . '/log',
    'tmp_path' => dirname(__DIR__) . '/tmp',
    'per_page' => 25,
];
