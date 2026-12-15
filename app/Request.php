<?php
declare(strict_types=1);

namespace App;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly string $queryString,
        public readonly bool $trailingSlash = false,
        public readonly bool $invalid = false,
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = parse_url($uri, PHP_URL_PATH);
        if (!is_string($rawPath) || $rawPath === '') {
            $rawPath = '/';
        }

        $queryString = parse_url($uri, PHP_URL_QUERY);
        if (!is_string($queryString)) {
            $queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');
        }

        $invalid = false;
        if (str_contains($rawPath, "\0")
            || str_contains($rawPath, '\\')
            || stripos($rawPath, '%00') !== false
            || stripos($rawPath, '%5c') !== false) {
            $invalid = true;
        }

        // Decode exactly once: never decode a second time.
        $decoded = rawurldecode($rawPath);
        if (str_contains($decoded, "\0")
            || str_contains($decoded, '\\')
            || str_contains($decoded, '//')
            || preg_match('#(^|/)\.\.?(/|$)#', $decoded)) {
            $invalid = true;
        }

        $path = '/' . ltrim($decoded, '/');
        $trailingSlash = $path !== '/' && str_ends_with($path, '/');
        if ($trailingSlash) {
            $path = rtrim($path, '/');
            if ($path === '') {
                $path = '/';
            }
        }

        return new self($method, $path, $queryString, $trailingSlash, $invalid);
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function isPlayerAuth(): bool
    {
        return str_starts_with($this->path, '/player-auth/');
    }
}
