<?php
declare(strict_types=1);

use Redmine\Core\Auth;
use Redmine\Core\I18n;
use Redmine\Core\Permission;
use Redmine\Core\Session;
use Redmine\Core\Setting;
use Redmine\Core\TextFormatter;
use Redmine\Core\View;
use Redmine\Models\User;

function h(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function l(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

function csrf_field(): string
{
    return '<input type="hidden" name="authenticity_token" value="' . h(Session::csrfToken()) . '">';
}

function csrf_token(): string
{
    return Session::csrfToken();
}

function sprite_icon(string $name, ?string $label = null, int $size = 18, bool $iconOnly = false, string $cssClass = ''): string
{
    $svg = '<svg class="s' . $size . ' icon-svg ' . h($cssClass) . '" aria-hidden="true">'
        . '<use href="/assets/images/icons.svg#icon--' . h($name) . '"></use></svg>';
    if ($label !== null && $label !== '') {
        if ($iconOnly) {
            return $svg . '<span class="icon-label hidden">' . h($label) . '</span>';
        }
        return $svg . '<span class="icon-label">' . h($label) . '</span>';
    }
    return $svg;
}

function format_text(?string $text, ?array $project = null): string
{
    return TextFormatter::format($text, $project);
}

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    return I18n::getLocale() === 'ja' ? date('Y/m/d', $ts) : date('Y-m-d', $ts);
}

function format_time(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime . ' UTC');
    if ($ts === false) {
        $ts = strtotime($datetime);
    }
    if ($ts === false) {
        return $datetime;
    }
    return I18n::getLocale() === 'ja' ? date('Y/m/d H:i', $ts) : date('Y-m-d H:i', $ts);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime . ' UTC');
    if ($ts === false) {
        return $datetime;
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return l('label_less_than_a_minute');
    }
    if ($diff < 3600) {
        return l('label_x_minutes', ['count' => (int)floor($diff / 60)]);
    }
    if ($diff < 86400) {
        return l('label_x_hours', ['count' => (int)floor($diff / 3600)]);
    }
    return l('label_x_days', ['count' => (int)floor($diff / 86400)]);
}

function user_full_name(?array $user): string
{
    if (!$user) {
        return l('label_user_anonymous');
    }
    if (($user['type'] ?? 'User') === 'Group') {
        return (string)($user['lastname'] ?? $user['login'] ?? '');
    }
    $first = trim((string)($user['firstname'] ?? ''));
    $last = trim((string)($user['lastname'] ?? ''));
    if (I18n::getLocale() === 'ja') {
        $name = trim($last . ' ' . $first);
    } else {
        $name = trim($first . ' ' . $last);
    }
    return $name !== '' ? $name : (string)($user['login'] ?? 'Anonymous');
}

function link_to_user(?array $user): string
{
    if (!$user || empty($user['id'])) {
        return h(l('label_user_anonymous'));
    }
    $name = user_full_name($user);
    if (($user['type'] ?? 'User') === 'Group') {
        return '<span class="user group">' . h($name) . '</span>';
    }
    return '<a class="user active" href="/users/' . (int)$user['id'] . '">' . h($name) . '</a>';
}

function user_avatar(?array $user, int $size = 24): string
{
    $name = user_full_name($user);
    $initial = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
    if ($initial === '') {
        $initial = '?';
    }
    $colors = ['#3A78A3', '#2B8A3E', '#C92A2A', '#D9480F', '#5F3DC4', '#0B7285', '#862E9C'];
    $idx = $user && isset($user['id']) ? ((int)$user['id'] % count($colors)) : 0;
    $bg = $colors[$idx];
    return sprintf(
        '<span class="avatar" style="display:inline-flex;align-items:center;justify-content:center;width:%dpx;height:%dpx;border-radius:50%%;background:%s;color:#fff;font-weight:700;font-size:%dpx;vertical-align:middle;line-height:1;">%s</span>',
        $size,
        $size,
        $bg,
        max(10, (int)round($size * 0.48)),
        h($initial)
    );
}

function progress_bar(int|float $pct, string $width = '80px', ?string $legend = null): string
{
    $pct = max(0, min(100, (int)round($pct)));
    $todo = 100 - $pct;
    $html = '<table class="progress progress-' . $pct . '" style="width:' . h($width) . ';"><tr>';
    if ($pct > 0) {
        $html .= '<td style="width:' . $pct . '%;" class="closed" title="' . $pct . '%"></td>';
    }
    if ($todo > 0) {
        $html .= '<td style="width:' . $todo . '%;" class="todo"></td>';
    }
    $html .= '</tr></table>';
    if ($legend !== null) {
        $html .= '<p class="percent">' . h($legend) . '</p>';
    }
    return $html;
}

function format_filesize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
}

function can(string $permission, ?array $project = null): bool
{
    return Permission::allowed($permission, $project, Auth::user());
}

function setting(string $name, mixed $default = null): mixed
{
    return Setting::get($name, $default);
}

function render_partial(string $template, array $data = []): string
{
    return View::renderPartial($template, $data);
}

function start_section(string $name): void
{
    View::startSection($name);
}

function end_section(): void
{
    View::endSection();
}

function pagination_links(int $page, int $perPage, int $total, string $baseUrl, array $query = []): string
{
    $totalPages = max(1, (int)ceil($total / $perPage));
    $start = $total === 0 ? 0 : (($page - 1) * $perPage + 1);
    $end = min($total, $page * $perPage);
    unset($query['page']);

    $buildUrl = function (int $p) use ($baseUrl, $query): string {
        $q = array_merge($query, ['page' => $p]);
        return $baseUrl . '?' . http_build_query($q);
    };

    $html = '<span class="pagination"><ul class="pages">';
    if ($page > 1) {
        $html .= '<li class="previous page"><a href="' . h($buildUrl($page - 1)) . '">« ' . h(l('label_previous')) . '</a></li>';
    } else {
        $html .= '<li class="previous"><span>« ' . h(l('label_previous')) . '</span></li>';
    }
    for ($i = max(1, $page - 3); $i <= min($totalPages, $page + 3); $i++) {
        if ($i === $page) {
            $html .= '<li class="current"><span>' . $i . '</span></li>';
        } else {
            $html .= '<li class="page"><a href="' . h($buildUrl($i)) . '">' . $i . '</a></li>';
        }
    }
    if ($page < $totalPages) {
        $html .= '<li class="next page"><a href="' . h($buildUrl($page + 1)) . '">' . h(l('label_next')) . ' »</a></li>';
    } else {
        $html .= '<li class="next"><span>' . h(l('label_next')) . ' »</span></li>';
    }
    $html .= '</ul> <span class="items">(' . $start . '-' . $end . '/' . $total . ')</span></span>';
    return $html;
}
