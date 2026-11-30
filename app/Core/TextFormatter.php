<?php
declare(strict_types=1);

namespace Redmine\Core;

/**
 * Redmine CommonMark / Markdown + Redmine Wiki syntax formatter
 * Supports headings, bold, italic, strikethrough, inline code, fenced code blocks,
 * blockquotes, lists, tables, links, #123 issue links, and [[WikiPage]] links.
 */
final class TextFormatter
{
    public static function format(?string $text, ?array $project = null): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $codeBlocks = [];

        // Extract fenced code blocks
        $text = preg_replace_callback('/```([a-zA-Z0-9_+-]*)\n(.*?)```/s', function (array $m) use (&$codeBlocks): string {
            $idx = count($codeBlocks);
            $lang = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
            $code = htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8');
            $class = $lang !== '' ? " class=\"language-{$lang}\"" : '';
            $codeBlocks[$idx] = "<pre><code{$class}>{$code}</code></pre>";
            return "\x00CODEBLOCK{$idx}\x00";
        }, $text);

        $lines = explode("\n", $text);
        $html = [];
        $inUl = false;
        $inOl = false;
        $inBlockquote = false;
        $inTable = false;
        $paragraph = [];

        $flushParagraph = function () use (&$paragraph, &$html, $project): void {
            if (!empty($paragraph)) {
                $content = self::formatInline(implode("<br>\n", $paragraph), $project);
                $html[] = "<p>{$content}</p>";
                $paragraph = [];
            }
        };
        $closeLists = function () use (&$inUl, &$inOl, &$inBlockquote, &$inTable, &$html): void {
            if ($inUl) { $html[] = '</ul>'; $inUl = false; }
            if ($inOl) { $html[] = '</ol>'; $inOl = false; }
            if ($inBlockquote) { $html[] = '</blockquote>'; $inBlockquote = false; }
            if ($inTable) { $html[] = '</tbody></table>'; $inTable = false; }
        };

        $lineCount = count($lines);
        for ($i = 0; $i < $lineCount; $i++) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '') {
                $flushParagraph();
                $closeLists();
                continue;
            }

            if (preg_match('/^\x00CODEBLOCK(\d+)\x00$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $html[] = $codeBlocks[(int)$m[1]];
                continue;
            }

            // Horizontal rule
            if (preg_match('/^([-*_])\1{2,}$/', $trimmed)) {
                $flushParagraph();
                $closeLists();
                $html[] = '<hr />';
                continue;
            }

            // Headings (# to ######) or Textile h1. to h6.
            if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $level = strlen($m[1]);
                $content = self::formatInline($m[2], $project);
                $html[] = "<h{$level}>{$content}</h{$level}>";
                continue;
            }
            if (preg_match('/^h([1-6])\.\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $level = (int)$m[1];
                $content = self::formatInline($m[2], $project);
                $html[] = "<h{$level}>{$content}</h{$level}>";
                continue;
            }

            // Markdown table
            if (str_starts_with($trimmed, '|') && str_ends_with($trimmed, '|')) {
                $flushParagraph();
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                $cells = array_map('trim', explode('|', trim($trimmed, '|')));
                // Check if next line is separator
                if (!$inTable && isset($lines[$i + 1]) && preg_match('/^\|[\s:\-|]+\|$/', trim($lines[$i + 1]))) {
                    $html[] = '<table class="list"><thead><tr>';
                    foreach ($cells as $c) {
                        $html[] = '<th>' . self::formatInline($c, $project) . '</th>';
                    }
                    $html[] = '</tr></thead><tbody>';
                    $inTable = true;
                    $i++; // skip separator
                    continue;
                }
                if (!$inTable) {
                    $html[] = '<table class="list"><tbody>';
                    $inTable = true;
                }
                $html[] = '<tr>';
                foreach ($cells as $c) {
                    $html[] = '<td>' . self::formatInline($c, $project) . '</td>';
                }
                $html[] = '</tr>';
                continue;
            } elseif ($inTable) {
                $html[] = '</tbody></table>';
                $inTable = false;
            }

            // Blockquote
            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                if (!$inBlockquote) {
                    $html[] = '<blockquote>';
                    $inBlockquote = true;
                }
                $html[] = '<p>' . self::formatInline($m[1], $project) . '</p>';
                continue;
            } elseif ($inBlockquote) {
                $html[] = '</blockquote>';
                $inBlockquote = false;
            }

            // Unordered list
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                if (!$inUl) {
                    $html[] = '<ul>';
                    $inUl = true;
                }
                $item = $m[1];
                // Task list support
                if (preg_match('/^\[( |x|X)\]\s+(.+)$/', $item, $tm)) {
                    $checked = strtolower($tm[1]) === 'x' ? ' checked disabled' : ' disabled';
                    $html[] = '<li><input type="checkbox"' . $checked . '> ' . self::formatInline($tm[2], $project) . '</li>';
                } else {
                    $html[] = '<li>' . self::formatInline($item, $project) . '</li>';
                }
                continue;
            } elseif ($inUl) {
                $html[] = '</ul>';
                $inUl = false;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if (!$inOl) {
                    $html[] = '<ol>';
                    $inOl = true;
                }
                $html[] = '<li>' . self::formatInline($m[1], $project) . '</li>';
                continue;
            } elseif ($inOl) {
                $html[] = '</ol>';
                $inOl = false;
            }

            $paragraph[] = $line;
        }

        $flushParagraph();
        $closeLists();

        $out = implode("\n", $html);
        // Restore any inline placeholders if missed
        foreach ($codeBlocks as $idx => $block) {
            $out = str_replace("\x00CODEBLOCK{$idx}\x00", $block, $out);
        }
        return '<div class="wiki">' . $out . '</div>';
    }

    private static function formatInline(string $text, ?array $project = null): string
    {
        // Escape HTML first for XSS safety
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // Inline code
        $codes = [];
        $text = preg_replace_callback('/`([^`]+)`/', function (array $m) use (&$codes): string {
            $i = count($codes);
            $codes[$i] = '<code>' . $m[1] . '</code>';
            return "\x00IC{$i}\x00";
        }, $text);

        // Markdown links [text](url)
        $text = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/', function (array $m): string {
            $url = $m[2];
            $ext = str_starts_with($url, 'http') ? ' class="external" target="_blank" rel="noopener"' : '';
            return "<a href=\"{$url}\"{$ext}>{$m[1]}</a>";
        }, $text);

        // Wiki links [[Page]] or [[Page|Label]]
        if ($project !== null) {
            $ident = rawurlencode((string)$project['identifier']);
            $text = preg_replace_callback('/\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/', function (array $m) use ($ident): string {
                $page = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                $label = $m[2] ?? $m[1];
                $slug = rawurlencode(str_replace(' ', '_', trim($page)));
                return "<a class=\"wiki-page\" href=\"/projects/{$ident}/wiki/{$slug}\">{$label}</a>";
            }, $text);
        }

        // Redmine issue links (#123)
        $text = preg_replace_callback('/(?<=^|[\s(])#(\d+)\b/', function (array $m): string {
            $id = (int)$m[1];
            return "<a class=\"issue\" href=\"/issues/{$id}\">#{$id}</a>";
        }, $text);

        // Auto-link bare URLs
        $text = preg_replace_callback('/(?<!href="|">)(https?:\/\/[^\s<]+)/', function (array $m): string {
            $url = $m[1];
            return "<a href=\"{$url}\" class=\"external\" target=\"_blank\" rel=\"noopener\">{$url}</a>";
        }, $text);

        // Bold, italic, strikethrough
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $text);
        $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text);
        $text = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text);

        foreach ($codes as $i => $code) {
            $text = str_replace("\x00IC{$i}\x00", $code, $text);
        }

        return $text;
    }
}
