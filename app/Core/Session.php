<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Session
{
    private static bool $started = false;
    private static array $memoryStore = [];
    private static bool $useMemory = false;

    public static function start(bool $forceMemory = false): void
    {
        if (self::$started) {
            return;
        }
        if ($forceMemory || PHP_SAPI === 'cli') {
            self::$useMemory = true;
            self::$started = true;
            if (!isset(self::$memoryStore['_csrf_token'])) {
                self::$memoryStore['_csrf_token'] = bin2hex(random_bytes(32));
            }
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            $tmpSessions = REDMINE_ROOT . '/tmp/sessions';
            if (!is_dir($tmpSessions)) {
                mkdir($tmpSessions, 0775, true);
            }
            session_save_path($tmpSessions);
            session_name('_redmine_session');
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'path' => '/',
            ]);
            session_start();
        }
        self::$started = true;
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private static function &store(): array
    {
        self::start();
        if (self::$useMemory) {
            return self::$memoryStore;
        }
        return $_SESSION;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $store = &self::store();
        return $store[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $store = &self::store();
        $store[$key] = $value;
    }

    public static function remove(string $key): void
    {
        $store = &self::store();
        unset($store[$key]);
    }

    public static function regenerate(): void
    {
        self::start();
        if (!self::$useMemory && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (self::$useMemory) {
            self::$memoryStore = ['_csrf_token' => bin2hex(random_bytes(32))];
            return;
        }
        self::start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }

    public static function flash(string $type, string $message): void
    {
        $store = &self::store();
        $store['_flash'][$type] = $message;
    }

    public static function consumeFlashes(): array
    {
        $store = &self::store();
        $flashes = $store['_flash'] ?? [];
        unset($store['_flash']);
        return $flashes;
    }

    public static function csrfToken(): string
    {
        $store = &self::store();
        if (empty($store['_csrf_token'])) {
            $store['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$store['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        return hash_equals(self::csrfToken(), $token);
    }

    public static function resetMemory(): void
    {
        self::$memoryStore = [];
        self::$started = false;
    }
}
