<?php
declare(strict_types=1);

namespace App;

final class Router
{
    /** @var Route[]|null */
    private static ?array $routes = null;

    public static function dispatch(?Request $request = null): void
    {
        $request ??= Request::fromGlobals();

        if ($request->isApi()) {
            self::applyCorsHeaders();
        }

        if ($request->invalid) {
            self::notFound($request);
            return;
        }

        if ($request->trailingSlash && $request->path !== '/') {
            if (in_array($request->method, ['GET', 'HEAD'], true)) {
                $target = $request->path . ($request->queryString !== '' ? '?' . $request->queryString : '');
                redirect($target, [], 301);
            }
            self::notFound($request);
            return;
        }

        if ($request->method === 'OPTIONS' && $request->isApi()) {
            self::sendOptionsHeaders();
            http_response_code(204);
            return;
        }

        $routes = self::routes();
        $pathMatched = false;
        $allowedMethods = [];

        foreach ($routes as $route) {
            $params = $route->matchPath($request->path);
            if ($params === null) {
                continue;
            }
            $pathMatched = true;
            if ($route->allowsMethod($request->method)) {
                self::dispatchRoute($route, $request, $params);
                return;
            }
            $allowedMethods = array_merge($allowedMethods, $route->methods);
        }

        if ($pathMatched) {
            self::methodNotAllowed($request, array_values(array_unique($allowedMethods)));
            return;
        }

        self::dispatchLegacy($request);
    }

    /**
     * @return Route[]
     */
    private static function routes(): array
    {
        if (self::$routes === null) {
            $routes = [];
            foreach (gmi_route_definitions() as $definition) {
                $routes[] = new Route($definition);
            }
            // Static segments win; then fewer parameters. Keep table order on ties.
            usort($routes, static function (Route $a, Route $b): int {
                if ($a->staticCount() !== $b->staticCount()) {
                    return $b->staticCount() <=> $a->staticCount();
                }
                return $a->dynamicCount() <=> $b->dynamicCount();
            });
            self::$routes = $routes;
        }
        return self::$routes;
    }

    /**
     * @param array<string, string> $params
     */
    private static function dispatchRoute(Route $route, Request $request, array $params): void
    {
        $strictGet = $route->option('strict_get', []);
        foreach ($strictGet as $target => $param) {
            $value = $params[$param] ?? '';
            if (array_key_exists($target, $_GET) && $_GET[$target] !== '' && (string) $_GET[$target] !== (string) $value) {
                self::apiError('Parameter conflict: ' . $target, 'ValidationError', 400);
                return;
            }
        }

        $strictPost = $route->option('strict_post', []);
        foreach ($strictPost as $target => $param) {
            $value = $params[$param] ?? '';
            if (array_key_exists($target, $_POST) && $_POST[$target] !== '' && (string) $_POST[$target] !== (string) $value) {
                self::apiError('Parameter conflict: ' . $target, 'ValidationError', 400);
                return;
            }
        }

        $get = $_GET;
        foreach (($route->option('query', []) ?? []) as $key => $value) {
            $get[$key] = $value;
        }
        foreach (($route->option('get', []) ?? []) as $target => $param) {
            $get[$target] = $params[$param] ?? null;
        }
        $_GET = $get;

        foreach (($route->option('post', []) ?? []) as $target => $param) {
            $_POST[$target] = $params[$param] ?? null;
        }

        $query = $request->queryString;
        $_SERVER['REQUEST_METHOD'] = $request->method;
        $_SERVER['PHP_SELF'] = $request->path;
        $_SERVER['SCRIPT_NAME'] = $request->path;
        $_SERVER['REQUEST_URI'] = $request->path . ($query !== '' ? '?' . $query : '');

        $GLOBALS['gmi_route'] = [
            'name' => $route->name,
            'params' => $params,
        ];

        if ($route->option('status') !== null) {
            http_response_code((int) $route->option('status'));
        }

        self::includeHandler($route->handler);
    }

    private static function dispatchLegacy(Request $request): void
    {
        $legacy = gmi_legacy_routes();
        $entry = $legacy[$request->path] ?? null;

        if ($entry === null) {
            self::notFound($request);
            return;
        }

        $isRead = in_array($request->method, ['GET', 'HEAD'], true);
        $isAjax = !empty($_GET['ajax']) || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);
        $shouldRedirect = $isRead
            && !$isAjax
            && (($entry['redirect'] ?? true) !== false);

        if ($shouldRedirect) {
            $remaining = [];
            $canonical = legacy_canonicalize_path($request->path, $_GET, $remaining);
            if ($canonical !== null) {
                redirect($canonical, $remaining, 301);
            }
        }

        $handler = $entry['handler'] ?? ltrim($request->path, '/');
        $_SERVER['PHP_SELF'] = '/' . ltrim((string) $handler, '/');
        $_SERVER['SCRIPT_NAME'] = '/' . ltrim((string) $handler, '/');
        $GLOBALS['gmi_route'] = [
            'name' => $entry['route'] ?? 'legacy',
            'params' => [],
        ];

        self::includeHandler((string) $handler);
    }

    private static function includeHandler(string $handler): void
    {
        // Root scripts were written as top-level controllers. Declaring the
        // shared service variables as globals keeps models and helper
        // functions working when the handler is included from the router.
        global $config, $db, $user, $cryptKey, $langData, $currentLang, $availableLangs, $defaultLang;
        global $dbTableUsers, $dbTableGames, $dbTablePlayers, $dbTableScores, $dbTableBans;
        global $dbTableAchievements, $dbTablePlayerAchievements, $dbTableCloudSaves, $dbTableLeaderboards;
        global $dbTableTeams, $dbTableTeamMembers, $dbTableMigrations, $dbTableHeroGameScores;
        global $dbTableApiCalls, $dbTableSyncOperations, $dbTableSupportConversations, $dbTableSupportMessages;
        global $dbTableUserLoginSessions, $dbTableApiTokens, $dbTableApiAuditLog;
        global $dbTableGameStorage, $dbTablePlayerStorage;
        global $view, $pageName, $pageTitle, $pageDesc, $breadcrumbs, $backUrl, $hidePageHeader;
        global $needsChart, $needsTableFilters, $footerMarginLeft;
        global $layoutPageTitle, $layoutPageDesc, $layoutPageBackUrl, $pageURI, $isIndexPage;
        global $gameNameShowBackIcon, $consentAnalytics, $consentDecided;

        $relative = ltrim($handler, '/');
        $full = ROOT_PATH . '/' . $relative;
        if (!is_file($full)) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Handler not found.';
            return;
        }

        $_SERVER['SCRIPT_FILENAME'] = $full;

        $previousCwd = getcwd() ?: ROOT_PATH;
        if (str_starts_with($relative, 'api/') || str_starts_with($relative, 'player-auth/')) {
            chdir(dirname($full));
        } else {
            chdir(ROOT_PATH);
        }

        try {
            require $full;
        } finally {
            chdir($previousCwd);
        }
    }

    private static function applyCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
    }

    private static function sendOptionsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-Support-Token, X-Requested-With');
    }

    /**
     * @param string[] $allowed
     */
    private static function methodNotAllowed(Request $request, array $allowed): void
    {
        $allowHeader = implode(', ', $allowed);
        if ($request->isApi() && !in_array('OPTIONS', $allowed, true)) {
            $allowHeader .= ($allowHeader !== '' ? ', ' : '') . 'OPTIONS';
        }
        if ($allowHeader !== '') {
            header('Allow: ' . $allowHeader);
        }

        if ($request->isApi() || $request->isPlayerAuth()) {
            self::apiError('Request method not allowed', 'MethodNotAllowed', 405);
            return;
        }

        http_response_code(405);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Method Not Allowed';
    }

    private static function apiError(string $message, string $code, int $status): void
    {
        $GLOBALS['gmi_request_error'] = [
            'code' => $code,
            'message' => $message,
        ];
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode([
            'message' => $message,
            'code' => $code,
            'status' => $status,
        ]);
    }

    private static function notFound(Request $request): void
    {
        http_response_code(404);
        $_SERVER['PHP_SELF'] = $request->path;
        $_SERVER['SCRIPT_NAME'] = $request->path;
        $GLOBALS['gmi_route'] = ['name' => 'not-found', 'params' => []];

        self::includeHandler('404.php');
    }
}
