<?php

declare(strict_types=1);

namespace Panelume\Support;

use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteContextResolver;

class PanelPath
{
    public static function prefix(?string $fallback = null): string
    {
        $prefix = self::requestPrefix()
            ?? self::configPrefix()
            ?? $fallback
            ?? 'admin';

        return trim((string) $prefix, '/');
    }

    public static function url(string $path, ?string $prefix = null): string
    {
        $normalizedPath = ltrim($path, '/');
        $resolvedPrefix = trim((string) ($prefix ?? self::prefix()), '/');

        if ($resolvedPrefix === '') {
            return '/'.$normalizedPath;
        }

        return '/'.$resolvedPrefix.'/'.$normalizedPath;
    }

    private static function requestPrefix(): ?string
    {
        if (!function_exists('request') || !function_exists('app')) {
            return null;
        }

        try {
            if (! app()->bound('request')) {
                return null;
            }

            $request = request();
            if (app()->bound(PanelRegistry::class)) {
                $resolver = new PanelRouteContextResolver(app(PanelRegistry::class));
                $panel = $resolver->resolve($request);

                if ($panel !== null) {
                    return $panel->prefix;
                }
            }

            /** @var mixed $route */
            $route = $request->route();
            if (is_object($route) && method_exists($route, 'getPrefix')) {
                $routePrefix = trim((string) $route->getPrefix(), '/');
                if ($routePrefix !== '') {
                    return $routePrefix;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private static function configPrefix(): ?string
    {
        if (!function_exists('config')) {
            return null;
        }

        try {
            $panels = config('fastpanel.panels', []);
            if (is_array($panels)) {
                foreach ($panels as $panel) {
                    if (is_array($panel) && !empty($panel['prefix'])) {
                        return (string) $panel['prefix'];
                    }
                }
            }

            $prefix = config('fastpanel.prefix');
            if (is_string($prefix) && trim($prefix, '/') !== '') {
                return $prefix;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
