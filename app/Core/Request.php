<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Request
{
    public string $method;
    public string $path;
    public array $query;
    public array $body;
    public array $files;
    public array $headers;
    public array $params = [];
    public string $format = 'html';

    public function __construct(
        ?string $method = null,
        ?string $uri = null,
        ?array $query = null,
        ?array $body = null,
        ?array $files = null,
        ?array $headers = null
    ) {
        $rawMethod = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $this->query = $query ?? $_GET;
        $this->body = $body ?? $_POST;
        $this->files = $files ?? $_FILES;
        $this->headers = $headers ?? $this->parseHeaders();

        // Parse JSON request body if Content-Type is application/json
        $contentType = $this->header('content-type', '');
        if (str_contains(strtolower($contentType), 'application/json') && empty($this->body)) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->body = $decoded;
                }
            }
        }

        // Method override via _method (Rails convention)
        if ($rawMethod === 'POST' && isset($this->body['_method'])) {
            $override = strtoupper((string)$this->body['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $rawMethod = $override;
            }
        }
        $this->method = $rawMethod;

        $rawUri = $uri ?? ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $path = $parsedPath !== false && $parsedPath !== null ? rawurldecode($parsedPath) : '/';

        // Detect .json / .csv / .atom / .txt format extension
        if (preg_match('/\.(json|csv|xml|atom|txt)$/i', $path, $m)) {
            $this->format = strtolower($m[1]);
            $path = substr($path, 0, -strlen($m[0]));
        } elseif (isset($this->query['format']) && in_array($this->query['format'], ['json', 'csv', 'xml', 'atom', 'txt'], true)) {
            $this->format = $this->query['format'];
        } elseif (str_contains(strtolower($this->header('accept', '')), 'application/json')) {
            $this->format = 'json';
        }

        $path = '/' . trim($path, '/');
        $this->path = $path;
    }

    private function parseHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string)$value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = (string)$value;
            }
        }
        return $headers;
    }

    public function header(string $name, string $default = ''): string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->body)) {
            return $this->body[$key];
        }
        if (array_key_exists($key, $this->query)) {
            return $this->query[$key];
        }
        if (array_key_exists($key, $this->params)) {
            return $this->params[$key];
        }
        return $default;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function isJson(): bool
    {
        return $this->format === 'json';
    }

    public function isCsv(): bool
    {
        return $this->format === 'csv';
    }

    public function isAjax(): bool
    {
        return strtolower($this->header('x-requested-with')) === 'xmlhttprequest';
    }

    public function apiKey(): ?string
    {
        $headerKey = $this->header('x-redmine-api-key');
        if ($headerKey !== '') {
            return $headerKey;
        }
        $queryKey = $this->get('key');
        return is_string($queryKey) && $queryKey !== '' ? $queryKey : null;
    }
}
