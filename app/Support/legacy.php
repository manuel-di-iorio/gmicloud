<?php
declare(strict_types=1);

/**
 * Route table access and legacy .php -> canonical URL resolution.
 *
 * This file is loaded by app/bootstrap.php. It never opens the database.
 */

/**
 * @return array<string, array<string, mixed>>
 */
function gmi_legacy_routes(): array
{
    static $map = null;
    if ($map === null) {
        $map = require ROOT_PATH . '/routes/legacy.php';
    }
    return $map;
}

/**
 * @return array<int, array<string, mixed>>
 */
function gmi_route_definitions(): array
{
    static $defs = null;
    if ($defs === null) {
        $defs = array_merge(
            require ROOT_PATH . '/routes/web.php',
            require ROOT_PATH . '/routes/api.php'
        );
    }
    return $defs;
}

/**
 * @return array<string, mixed>|null
 */
function gmi_route_definition(string $name): ?array
{
    foreach (gmi_route_definitions() as $def) {
        if (($def['name'] ?? null) === $name) {
            return $def;
        }
    }
    return null;
}

/**
 * Build the canonical URL for a legacy path, or return null when the route
 * cannot be built safely (missing/invalid parameter, redirect disabled, ...).
 *
 * @param array<string, mixed> $query
 * @param array<string, mixed>|null $remainingQuery
 */
function legacy_canonicalize_path(string $path, array $query, ?array &$remainingQuery = null): ?string
{
    $path = '/' . ltrim($path, '/');
    $legacy = gmi_legacy_routes();
    $entry = $legacy[$path] ?? null;
    if ($entry === null) {
        return null;
    }
    if (($entry['redirect'] ?? true) === false) {
        return null;
    }

    $targetRoute = $entry['route'] ?? null;
    $paramsMap = $entry['params'] ?? [];
    $extraConsume = $entry['consume'] ?? [];

    // Tab based variations, e.g. game.php?tab=players -> /games/12/players.
    if ($targetRoute === null && isset($entry['tab_routes'][$query['tab'] ?? ''])) {
        $targetRoute = $entry['tab_routes'][$query['tab']];
    }
    if (isset($entry['tab_routes']) && isset($query['tab']) && is_scalar($query['tab'])) {
        $tab = (string) $query['tab'];
        if (isset($entry['tab_routes'][$tab])) {
            $targetRoute = $entry['tab_routes'][$tab];
            if (is_array($targetRoute)) {
                $paramsMap = $targetRoute['params'] ?? $paramsMap;
                $extraConsume = $targetRoute['consume'] ?? $extraConsume;
                $targetRoute = $targetRoute['route'] ?? null;
            }
            $extraConsume[] = 'tab';
        }
    }

    foreach (($entry['variants'] ?? []) as $variant) {
        if (!legacy_variant_matches($variant, $query)) {
            continue;
        }
        $targetRoute = $variant['route'] ?? $targetRoute;
        $paramsMap = $variant['params'] ?? $paramsMap;
        $extraConsume = array_merge($extraConsume, $variant['consume'] ?? []);
        break;
    }

    if (!is_string($targetRoute) || $targetRoute === '') {
        return null;
    }

    $def = gmi_route_definition($targetRoute);
    if ($def === null) {
        return null;
    }

    $pattern = (string) $def['path'];
    $where = $def['where'] ?? [];
    $placeholders = [];
    if (preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $pattern, $m)) {
        $placeholders = $m[1];
    }

    $params = [];
    $consumed = $extraConsume;
    $reverse = [];
    foreach ($paramsMap as $sourceKey => $placeholder) {
        $reverse[(string) $placeholder] = (string) $sourceKey;
    }

    foreach ($placeholders as $placeholder) {
        $sourceKey = $reverse[$placeholder] ?? $placeholder;
        if (!array_key_exists($sourceKey, $query) || !is_scalar($query[$sourceKey])) {
            return null;
        }
        $value = (string) $query[$sourceKey];
        $wherePattern = $where[$placeholder] ?? '\d+';
        $fullPattern = '#^' . $wherePattern . '$#';
        if (!preg_match($fullPattern, $value)) {
            return null;
        }
        $params[$placeholder] = $value;
        $consumed[] = $sourceKey;
    }

    $remainingQuery = $query;
    foreach (array_unique($consumed) as $key) {
        unset($remainingQuery[$key]);
    }

    $built = '';
    $trimmed = trim($pattern, '/');
    if ($trimmed === '') {
        $built = '/';
    } else {
        $parts = [];
        foreach (explode('/', $trimmed) as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $segment, $sm)) {
                $parts[] = rawurlencode($params[$sm[1]] ?? '');
            } else {
                $parts[] = $segment;
            }
        }
        $built = '/' . implode('/', $parts);
    }

    return $built;
}

/**
 * @param array<string, mixed> $variant
 * @param array<string, mixed> $query
 */
function legacy_variant_matches(array $variant, array $query): bool
{
    foreach (($variant['has'] ?? []) as $key) {
        if (!array_key_exists($key, $query) || $query[$key] === '') {
            return false;
        }
    }
    foreach (($variant['match'] ?? []) as $key => $regex) {
        if (!isset($query[$key]) || !is_scalar($query[$key])) {
            return false;
        }
        if (!preg_match((string) $regex, (string) $query[$key])) {
            return false;
        }
    }
    foreach (($variant['query'] ?? []) as $key => $value) {
        if (!array_key_exists($key, $query) || (string) $query[$key] !== (string) $value) {
            return false;
        }
    }
    return true;
}

/**
 * Is this a legacy .php path known to the web router?
 */
function legacy_is_redirectable(string $path): bool
{
    $entry = gmi_legacy_routes()['/' . ltrim($path, '/')] ?? null;
    return $entry !== null && ($entry['redirect'] ?? true) !== false;
}
