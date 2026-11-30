<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Setting
{
    private static ?array $cache = null;

    public const DEFAULTS = [
        'app_title' => 'Redmine',
        'welcome_text' => '',
        'default_language' => 'ja',
        'login_required' => '0',
        'self_registration' => '3',
        'text_formatting' => 'common_mark',
        'per_page_options' => '25,50,100',
        'activity_days_default' => '30',
        'host_name' => 'localhost:8080',
        'protocol' => 'http',
        'attachment_max_size' => '5120',
        'rest_api_enabled' => '1',
        'default_projects_public' => '1',
        'default_projects_modules' => '["issue_tracking","time_tracking","news","documents","files","wiki","boards","calendar","gantt"]',
        'default_projects_tracker_ids' => '["1","2","3"]',
        'issue_done_ratio' => 'issue_field',
        'cross_project_issue_relations' => '0',
        'reactions_enabled' => '1',
        'webhooks_enabled' => '1',
        'ui_theme' => '',
        'gravatar_enabled' => '0',
        'mail_from' => 'redmine@example.net',
        'password_min_length' => '4',
    ];

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $values = self::DEFAULTS;
        if (Database::tableExists('settings')) {
            foreach (Database::fetchAll('SELECT name, value FROM settings') as $row) {
                $values[$row['name']] = $row['value'];
            }
        }
        self::$cache = $values;
        return $values;
    }

    public static function get(string $name, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($name, $all)) {
            return $all[$name];
        }
        return $default ?? (self::DEFAULTS[$name] ?? null);
    }

    public static function getBool(string $name): bool
    {
        $v = (string)self::get($name, '0');
        return in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
    }

    public static function getArray(string $name): array
    {
        $raw = self::get($name, '[]');
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string)$raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function set(string $name, mixed $value): void
    {
        if (is_array($value)) {
            $value = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
        } else {
            $value = (string)$value;
        }

        $now = gmdate('Y-m-d H:i:s');
        $existing = Database::fetchOne('SELECT id FROM settings WHERE name = ?', [$name]);
        if ($existing) {
            Database::update('settings', ['value' => $value, 'updated_on' => $now], 'id = ?', [$existing['id']]);
        } else {
            Database::insert('settings', ['name' => $name, 'value' => $value, 'updated_on' => $now]);
        }
        self::$cache = null;
    }
}
