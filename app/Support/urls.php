<?php
declare(strict_types=1);

require_once __DIR__ . '/legacy.php';

/**
 * Canonicalize a relative URL, preserving query string and fragment.
 * Legacy .php web URLs are mapped to their canonical route.
 * External URLs are returned unchanged.
 */
function canonicalize_url(string $url): string
{
    $url = str_replace(["\r", "\n"], '', trim($url));
    if ($url === '') {
        return '/';
    }

    if (preg_match('#^[A-Za-z][A-Za-z0-9+.-]*:#', $url) || str_starts_with($url, '//')) {
        return $url;
    }
    if (str_starts_with($url, '#')) {
        return $url;
    }

    $fragment = '';
    if (($hashPos = strpos($url, '#')) !== false) {
        $fragment = substr($url, $hashPos);
        $url = substr($url, 0, $hashPos);
    }

    $queryString = '';
    if (($qPos = strpos($url, '?')) !== false) {
        $queryString = substr($url, $qPos + 1);
        $url = substr($url, 0, $qPos);
    }

    if ($url === '') {
        return $url . ($queryString !== '' ? '?' . $queryString : '') . $fragment;
    }

    $path = '/' . ltrim($url, '/');
    $query = [];
    if ($queryString !== '') {
        parse_str($queryString, $query);
    }

    $remaining = [];
    $canonical = legacy_canonicalize_path($path, $query, $remaining);
    if ($canonical === null) {
        return $url . ($queryString !== '' ? '?' . $queryString : '') . $fragment;
    }

    $qs = $remaining ? '?' . http_build_query($remaining) : '';
    return $canonical . $qs . $fragment;
}

/**
 * Build an internal URL from a path and query parameters.
 *
 * @param array<string, mixed> $query
 */
function url(string $path, array $query = []): string
{
    $target = $path;
    if ($query) {
        $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($query);
    }
    return canonicalize_url($target);
}

/**
 * Send a redirect and stop.
 *
 * @param array<string, mixed> $query
 */
function redirect(string $target, array $query = [], int $status = 302, bool $allowExternal = false): never
{
    $target = str_replace(["\r", "\n"], '', trim($target));
    if ($target === '') {
        $target = '/';
    }

    $isExternal = (bool) preg_match('#^[A-Za-z][A-Za-z0-9+.-]*:#', $target);
    $isProtocolRelative = str_starts_with($target, '//');

    if ($isExternal || $isProtocolRelative) {
        if ($isExternal && $allowExternal) {
            header('Location: ' . $target, true, $status);
            exit;
        }
        $target = '/';
    } else {
        if (!str_starts_with($target, '/')) {
            $target = '/' . $target;
        }
        if ($query) {
            $fragment = '';
            if (($hashPos = strpos($target, '#')) !== false) {
                $fragment = substr($target, $hashPos);
                $target = substr($target, 0, $hashPos);
            }
            $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($query) . $fragment;
        }
        $target = canonicalize_url($target);
    }

    if (!str_starts_with($target, '/') || str_starts_with($target, '//')) {
        $target = '/';
    }

    header('Location: ' . $target, true, $status);
    exit;
}

/**
 * Redirect using a legacy .php target. It is canonicalized by redirect().
 *
 * @param array<string, mixed> $query
 */
function redirect_legacy(string $target, array $query = [], int $status = 302): never
{
    redirect($target, $query, $status);
}
