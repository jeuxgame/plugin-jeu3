<?php

declare(strict_types=1);

namespace Core;

class Request
{
    private string $method;
    private string $uri;
    private array $query;
    private array $body;
    private array $headers;
    private ?string $rawBody;

    private function __construct(
        string $method,
        string $uri,
        array $query,
        array $body,
        array $headers,
        ?string $rawBody
    ) {
        $this->method  = strtoupper($method);
        $this->uri     = $this->normalizeUri($uri);
        $this->query   = $query;
        $this->body    = $body;
        $this->headers = $this->normalizeHeaders($headers);
        $this->rawBody = $rawBody;
    }

    // ===============================
    // 🚀 FACTORY
    // ===============================
    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $_SERVER['REQUEST_URI'] ?? '/';

        $query = $_GET ?? [];

        // RAW BODY
        $raw = file_get_contents('php://input') ?: null;

        $body = [];

        if ($raw) {
            $decoded = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $body = $decoded;
            }
        }

        // fallback POST
        if (empty($body) && !empty($_POST)) {
            $body = $_POST;
        }

        $headers = function_exists('getallheaders')
            ? getallheaders()
            : self::extractHeadersFromServer();

        return new self($method, $uri, $query, $body, $headers, $raw);
    }

    // ===============================
    // 📌 CORE GETTERS
    // ===============================

    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function path(): string
    {
        return parse_url($this->uri, PHP_URL_PATH) ?? '/';
    }

    // ===============================
    // 🔎 QUERY PARAMS (FIX CRITIQUE)
    // ===============================
    public function get(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function query(string $key = null, $default = null)
    {
        return $this->get($key, $default);
    }

    // ===============================
    // 📦 BODY INPUT
    // ===============================
    public function input(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }

        return $this->body[$key] ?? $default;
    }

    public function json(): array
    {
        return $this->body;
    }

    public function raw(): ?string
    {
        return $this->rawBody;
    }

    // ===============================
    // 🔐 HEADERS
    // ===============================
    public function header(string $key, $default = null)
    {
        $key = strtolower($key);

        return $this->headers[$key] ?? $default;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('authorization');

        if (!$header) {
            return null;
        }

        if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    // ===============================
    // 🧠 INTERNALS
    // ===============================

    private function normalizeUri(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        return rtrim($path, '/') ?: '/';
    }

    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $key => $value) {
            $normalized[strtolower($key)] = $value;
        }

        return $normalized;
    }

    private static function extractHeadersFromServer(): array
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $header = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$header] = $value;
            }
        }

        return $headers;
    }
}