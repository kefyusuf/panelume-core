<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Panelume\Panel\Panel;
use Throwable;

final readonly class PanelEntryPointResolver
{
    public function __construct(
        private Router $router,
        private UrlGenerator $url,
    ) {}

    public function resolve(Request $request, Panel $panel): ?string
    {
        $intendedPath = $this->normalizedRequestPath($request);
        if (! $this->isSafeNavigation($request)
            || $intendedPath === null
            || ! $this->belongsToPanel($intendedPath, $panel)
            || $this->isAuthenticationPath($intendedPath, $panel)) {
            return null;
        }

        foreach (["fastpanel.{$panel->id}.login", 'fastpanel.login'] as $name) {
            if ($name === 'fastpanel.login' && $panel->id !== 'admin') {
                continue;
            }

            $route = $this->router->getRoutes()->getByName($name);
            if ($route === null
                || $route->getDomain() !== null
                || count(array_intersect(['GET', 'HEAD'], $route->methods())) === 0) {
                continue;
            }

            try {
                $target = $this->url->route($name, [], false);
            } catch (Throwable) {
                continue;
            }

            $normalizedTarget = $this->normalizedRelativePath($target);
            if ($normalizedTarget !== null
                && $this->belongsToPanel($normalizedTarget, $panel)
                && ! hash_equals($intendedPath, $normalizedTarget)) {
                return $normalizedTarget;
            }
        }

        return null;
    }

    public function rememberIntendedUrl(Request $request, Panel $panel, string $entryPoint): void
    {
        $intendedPath = $this->normalizedRequestPath($request);
        $entryPointPath = $this->normalizedRelativePath($entryPoint);

        if (! $request->hasSession()
            || ! $this->isSafeNavigation($request)
            || $intendedPath === null
            || $entryPointPath === null
            || ! $this->belongsToPanel($intendedPath, $panel)
            || ! $this->belongsToPanel($entryPointPath, $panel)
            || $this->isAuthenticationPath($intendedPath, $panel)
            || hash_equals($intendedPath, $entryPointPath)) {
            return;
        }

        $request->session()->put('url.intended', $intendedPath);
    }

    private function normalizedRequestPath(Request $request): ?string
    {
        $requestUri = $request->server->get('REQUEST_URI');
        if (! is_string($requestUri)) {
            return null;
        }

        $path = explode('?', $requestUri, 2)[0];

        return $this->normalizedRelativePath($path);
    }

    private function normalizedRelativePath(string $path): ?string
    {
        if ($path === ''
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '%')
            || str_contains($path, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return null;
        }

        if (parse_url($path, PHP_URL_SCHEME) !== null
            || parse_url($path, PHP_URL_HOST) !== null
            || parse_url($path, PHP_URL_PORT) !== null
            || parse_url($path, PHP_URL_QUERY) !== null
            || parse_url($path, PHP_URL_FRAGMENT) !== null) {
            return null;
        }

        $segments = explode('/', trim($path, '/'));
        if ($segments === ['']) {
            return '/';
        }

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return '/'.implode('/', $segments);
    }

    private function isAuthenticationPath(string $path, Panel $panel): bool
    {
        $prefix = trim($panel->prefix, '/');
        $relative = trim($path, '/');
        if ($prefix !== '') {
            if ($relative === $prefix) {
                return false;
            }

            $relative = substr($relative, strlen($prefix) + 1);
        }

        $firstSegment = explode('/', $relative, 2)[0];

        return in_array($firstSegment, ['login', 'logout', 'register', 'password', 'email'], true);
    }

    private function belongsToPanel(string $path, Panel $panel): bool
    {
        $path = trim($path, '/');
        $prefix = trim($panel->prefix, '/');

        return $prefix === '' || $path === $prefix || str_starts_with($path, $prefix.'/');
    }

    private function isSafeNavigation(Request $request): bool
    {
        return in_array($request->getMethod(), ['GET', 'HEAD'], true) && ! $request->expectsJson();
    }
}
