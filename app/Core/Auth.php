<?php
declare(strict_types=1);

namespace Redmine\Core;

use Redmine\Models\User;

final class Auth
{
    private static ?array $currentUser = null;
    private static bool $loaded = false;

    public static function reset(): void
    {
        self::$currentUser = null;
        self::$loaded = false;
    }

    public static function initFromRequest(Request $request): void
    {
        self::reset();

        // Check API key first for JSON/REST requests
        $apiKey = $request->apiKey();
        if ($apiKey !== null && Setting::getBool('rest_api_enabled')) {
            $token = Database::fetchOne(
                "SELECT user_id FROM tokens WHERE action = 'api' AND value = ?",
                [$apiKey]
            );
            if ($token) {
                $user = User::findActive((int)$token['user_id']);
                if ($user) {
                    self::$currentUser = $user;
                    self::$loaded = true;
                    return;
                }
            }
        }

        // Check HTTP Basic Auth for REST API
        $authHeader = $request->header('authorization');
        if (str_starts_with($authHeader, 'Basic ') && Setting::getBool('rest_api_enabled')) {
            $decoded = base64_decode(substr($authHeader, 6), true);
            if ($decoded !== false && str_contains($decoded, ':')) {
                [$login, $password] = explode(':', $decoded, 2);
                $user = User::authenticate($login, $password);
                if ($user) {
                    self::$currentUser = $user;
                    self::$loaded = true;
                    return;
                }
            }
        }

        // Check session
        $userId = Session::get('user_id');
        if ($userId) {
            $user = User::findActive((int)$userId);
            if ($user) {
                self::$currentUser = $user;
                self::$loaded = true;
                return;
            }
            Session::remove('user_id');
        }

        self::$loaded = true;
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            $userId = Session::get('user_id');
            if ($userId) {
                self::$currentUser = User::findActive((int)$userId);
            }
            self::$loaded = true;
        }
        return self::$currentUser;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function loggedIn(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        return $u !== null && (int)$u['admin'] === 1;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int)$user['id']);
        Database::update('users', ['last_login_on' => gmdate('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        self::$currentUser = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$currentUser = null;
        self::$loaded = true;
    }
}
