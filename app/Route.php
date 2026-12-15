<?php
declare(strict_types=1);

namespace App;

final class Route
{
    public readonly string $name;
    /** @var string[] */
    public readonly array $methods;
    public readonly string $path;
    public readonly string $handler;
    /** @var array<string, mixed> */
    public readonly array $options;
    private string $regex;
    /** @var array<int, array{static: bool, value: string, regex?: string}> */
    private array $segments = [];
    private int $staticCount = 0;
    private int $dynamicCount = 0;

    /**
     * @param array<string, mixed> $definition
     */
    public function __construct(array $definition)
    {
        $this->name = (string) $definition['name'];
        $methods = $definition['methods'] ?? ['GET'];
        $this->methods = array_values(array_unique(array_map(
            static fn ($m): string => strtoupper((string) $m),
            is_array($methods) ? $methods : [$methods]
        )));
        $path = (string) $definition['path'];
        $this->path = $path === '/' ? '/' : '/' . trim($path, '/');
        $this->handler = (string) $definition['handler'];
        $this->options = $definition;

        $trimmed = trim($this->path, '/');
        $rawSegments = $trimmed === '' ? [] : explode('/', $trimmed);
        $where = $definition['where'] ?? [];
        $regex = '';
        foreach ($rawSegments as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $segment, $m)) {
                $name = $m[1];
                $pattern = $where[$name] ?? '\d+';
                $regex .= '/(?P<' . $name . '>' . $pattern . ')';
                $this->segments[] = ['static' => false, 'value' => $name, 'regex' => $pattern];
                $this->dynamicCount++;
            } else {
                $regex .= '/' . preg_quote($segment, '#');
                $this->segments[] = ['static' => true, 'value' => $segment];
                $this->staticCount++;
            }
        }

        $this->regex = '#^' . ($regex === '' ? '/' : $regex) . '$#';
    }

    public function staticCount(): int
    {
        return $this->staticCount;
    }

    public function dynamicCount(): int
    {
        return $this->dynamicCount;
    }

    public function allowsMethod(string $method): bool
    {
        return in_array(strtoupper($method), $this->methods, true);
    }

    /**
     * @return array<string, string>|null
     */
    public function matchPath(string $path): ?array
    {
        if (!preg_match($this->regex, $path, $matches)) {
            return null;
        }

        $params = [];
        foreach ($this->segments as $segment) {
            if ($segment['static']) {
                continue;
            }
            $value = $matches[$segment['value']] ?? '';
            $params[$segment['value']] = (string) $value;
        }

        if (!$this->allowsParams($params)) {
            return null;
        }

        return $params;
    }

    /**
     * @param array<string, string> $params
     */
    public function allowsParams(array $params): bool
    {
        foreach (($this->options['allow'] ?? []) as $name => $allowed) {
            if (!is_array($allowed) || !in_array($params[$name] ?? null, $allowed, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string, string> $params
     */
    public function buildPath(array $params): string
    {
        if ($this->path === '/') {
            return '/';
        }

        $parts = [];
        foreach ($this->segments as $segment) {
            if ($segment['static']) {
                $parts[] = $segment['value'];
            } else {
                $parts[] = rawurlencode((string) ($params[$segment['value']] ?? ''));
            }
        }
        return '/' . implode('/', $parts);
    }

    /**
     * @return string[]
     */
    public function paramNames(): array
    {
        $names = [];
        foreach ($this->segments as $segment) {
            if (!$segment['static']) {
                $names[] = $segment['value'];
            }
        }
        return $names;
    }

    public function paramPattern(string $name): ?string
    {
        foreach ($this->segments as $segment) {
            if (!$segment['static'] && $segment['value'] === $name) {
                return $segment['regex'] ?? '\d+';
            }
        }
        return null;
    }

    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }
}
