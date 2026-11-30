<?php
declare(strict_types=1);

namespace Redmine\Core;

final class View
{
    private static array $sections = [];
    private static ?string $activeSection = null;

    public static function startSection(string $name): void
    {
        self::$activeSection = $name;
        ob_start();
    }

    public static function endSection(): void
    {
        if (self::$activeSection !== null) {
            self::$sections[self::$activeSection] = (self::$sections[self::$activeSection] ?? '') . ob_get_clean();
            self::$activeSection = null;
        }
    }

    public static function section(string $name): string
    {
        return self::$sections[$name] ?? '';
    }

    public static function hasSection(string $name): bool
    {
        return isset(self::$sections[$name]) && trim(self::$sections[$name]) !== '';
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/base'): string
    {
        self::$sections = [];
        self::$activeSection = null;

        $content = self::renderPartial($template, $data);

        if ($layout === null) {
            return $content;
        }

        $data['content'] = $content;
        return self::renderPartial($layout, $data);
    }

    public static function renderPartial(string $template, array $data = []): string
    {
        $path = REDMINE_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException("View template not found: {$template} ({$path})");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $path;
        return (string)ob_get_clean();
    }
}
