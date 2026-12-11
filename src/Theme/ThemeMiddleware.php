<?php

declare(strict_types=1);

namespace Panelume\Theme;

use Closure;
use Illuminate\Http\Request;

class ThemeMiddleware
{
    public function __construct(
        private ThemeService $themeService,
    ) {}

    /** @return mixed */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $theme = $user !== null
            ? $this->themeService->activeFor($user)
            : $this->themeService->active();
        if ($theme === null) {
            return $next($request);
        }

        $isDark = $request->cookie('theme_mode') === 'dark';
        $css = $this->themeService->generateCss($theme, $isDark);

        $request->attributes->set('fp_theme_css', $css);
        $request->attributes->set('fp_theme_config', $theme->config);

        return $next($request);
    }
}
