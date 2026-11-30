<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Response
{
    public int $status;
    public array $headers;
    public string $body;

    public function __construct(string $body = '', int $status = 200, array $headers = [])
    {
        $this->body = $body;
        $this->status = $status;
        $this->headers = array_merge(['Content-Type' => 'text/html; charset=utf-8'], $headers);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function text(string $text, int $status = 200, string $contentType = 'text/plain; charset=utf-8'): self
    {
        return new self($text, $status, ['Content-Type' => $contentType]);
    }

    public static function csv(string $csv, string $filename): self
    {
        return new self("\xEF\xBB\xBF" . $csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . str_replace('"', '', $filename) . '"',
        ]);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public static function file(string $filePath, string $filename, string $contentType = 'application/octet-stream', bool $inline = false): self
    {
        $content = is_file($filePath) ? (string)file_get_contents($filePath) : '';
        $disp = $inline ? 'inline' : 'attachment';
        $safeName = str_replace(['"', "\r", "\n"], '', $filename);
        return new self($content, 200, [
            'Content-Type' => $contentType,
            'Content-Length' => (string)strlen($content),
            'Content-Disposition' => "{$disp}; filename=\"{$safeName}\"",
        ]);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }
        echo $this->body;
    }
}
