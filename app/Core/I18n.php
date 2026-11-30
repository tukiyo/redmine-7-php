<?php
declare(strict_types=1);

namespace Redmine\Core;

final class I18n
{
    private static string $locale = 'ja';
    private static array $cache = [];

    public static function setLocale(string $locale): void
    {
        $locale = strtolower(trim($locale));
        if (!in_array($locale, ['ja', 'en'], true)) {
            $locale = 'ja';
        }
        self::$locale = $locale;
    }

    public static function getLocale(): string
    {
        return self::$locale;
    }

    public static function availableLanguages(): array
    {
        return [
            'ja' => 'Japanese (日本語)',
            'en' => 'English',
        ];
    }

    private static function load(string $locale): array
    {
        if (!isset(self::$cache[$locale])) {
            $path = REDMINE_ROOT . "/config/locales/{$locale}.php";
            self::$cache[$locale] = is_file($path) ? (require $path) : [];
        }
        return self::$cache[$locale];
    }

    public static function t(string $key, array $vars = [], ?string $locale = null): string
    {
        $lang = $locale ?? self::$locale;
        $dict = self::load($lang);
        $text = $dict[$key] ?? self::load('en')[$key] ?? $key;
        foreach ($vars as $k => $v) {
            $text = str_replace("%{{$k}}", (string)$v, $text);
        }
        return $text;
    }
}
