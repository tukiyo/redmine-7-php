<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Migrator
{
    public const CURRENT_VERSION = '20261130_70300';

    public static function migrate(): void
    {
        $pdo = Database::connect();
        $schemaPath = REDMINE_ROOT . '/db/schema.sql';
        $sql = (string)file_get_contents($schemaPath);
        $pdo->exec($sql);

        $exists = Database::fetchValue('SELECT version FROM schema_migrations WHERE version = ?', [self::CURRENT_VERSION]);
        if ($exists === null) {
            Database::insert('schema_migrations', [
                'version' => self::CURRENT_VERSION,
                'applied_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    public static function ensureInitialized(): void
    {
        if (!Database::tableExists('users')) {
            self::migrate();
            DefaultDataLoader::seedAdminAndBuiltins();
            if (DefaultDataLoader::noData()) {
                DefaultDataLoader::load(Setting::get('default_language', 'ja'));
            }
        }
    }
}
