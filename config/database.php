<?php
declare(strict_types=1);

return [
    'driver' => 'sqlite',
    'database' => getenv('REDMINE_DB_PATH') ?: dirname(__DIR__) . '/db/redmine.sqlite3',
    'pragmas' => [
        'foreign_keys' => 'ON',
        'journal_mode' => 'WAL',
        'synchronous' => 'NORMAL',
        'busy_timeout' => '5000',
    ],
];
