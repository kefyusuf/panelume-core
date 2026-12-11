<?php

declare(strict_types=1);

namespace Panelume\Theme;

use Illuminate\Database\QueryException;

class ThemeService
{
    public function all(): array
    {
        return Theme::orderBy('name')->get()->all();
    }

    public function find(int $id): ?Theme
    {
        return Theme::find($id);
    }

    public function create(array $data): Theme
    {
        $theme = Theme::create([
            'name' => $data['name'],
            'config' => $data['config'] ?? $this->defaultConfig(),
            'is_active' => $data['is_active'] ?? false,
            'is_dark' => $data['is_dark'] ?? false,
            'user_id' => $data['user_id'] ?? null,
        ]);

        if ($theme->is_active) {
            $this->deactivateOthers($theme->id);
        }

        return $theme;
    }

    public function update(int $id, array $data): Theme
    {
        $theme = Theme::findOrFail($id);
        $theme->update($data);

        if ($theme->is_active) {
            $this->deactivateOthers($theme->id);
        }

        return $theme;
    }

    public function delete(int $id): void
    {
        Theme::destroy($id);
    }

    public function apply(int $id): Theme
    {
        $theme = Theme::findOrFail($id);
        Theme::where('is_active', true)->update(['is_active' => false]);
        $theme->update(['is_active' => true]);

        return $theme;
    }

    public function active(): ?Theme
    {
        try {
            return Theme::where('is_active', true)->first();
        } catch (QueryException $e) {
            return null;
        }
    }

    /** @param mixed $user */
    public function activeFor($user): ?Theme
    {
        $userId = is_object($user)
            ? (method_exists($user, 'getAuthIdentifier') ? $user->getAuthIdentifier() : ($user->id ?? null))
            : $user;

        try {
            if ($userId !== null) {
                $theme = Theme::where('is_active', true)
                    ->where('user_id', $userId)
                    ->first();

                if ($theme) {
                    return $theme;
                }
            }

            return Theme::where('is_active', true)
                ->whereNull('user_id')
                ->first();
        } catch (QueryException $e) {
            return null;
        }
    }

    public function deactivateOthers(int $exceptId): void
    {
        Theme::where('is_active', true)->where('id', '!=', $exceptId)->update(['is_active' => false]);
    }

    public function defaultConfig(): array
    {
        return [
            'colors' => [
                'primary' => '#3b82f6',
                'primary_hover' => '#2563eb',
                'success' => '#22c55e',
                'warning' => '#f59e0b',
                'error' => '#ef4444',
                'text' => '#1e293b',
                'muted' => '#94a3b8',
                'border' => '#e2e8f0',
                'card_bg' => '#ffffff',
                'header_bg' => '#f8fafc',
                'badge_bg' => '#e2e8f0',
                'badge_color' => '#475569',
            ],
            'colors_dark' => [
                'primary' => '#60a5fa',
                'primary_hover' => '#3b82f6',
                'success' => '#4ade80',
                'warning' => '#fbbf24',
                'error' => '#f87171',
                'text' => '#f1f5f9',
                'muted' => '#64748b',
                'border' => '#334155',
                'card_bg' => '#1e293b',
                'header_bg' => '#0f172a',
                'badge_bg' => '#334155',
                'badge_color' => '#cbd5e1',
            ],
            'font' => [
                'family' => 'system-ui, sans-serif',
            ],
            'spacing' => [
                'radius' => '6px',
                'radius_lg' => '8px',
                'shadow_sm' => '0 1px 3px rgba(0,0,0,0.08)',
                'shadow_md' => '0 4px 6px rgba(0,0,0,0.07)',
            ],
            'branding' => [
                'logo_url' => null,
                'favicon_url' => null,
                'app_name' => 'Panelume',
            ],
        ];
    }

    public function generateCss(?Theme $theme = null, bool $dark = false): string
    {
        if ($theme === null) {
            $theme = $this->active();
        }
        if ($theme === null) {
            return '';
        }

        /** @var mixed $rawConfig */
        $rawConfig = $theme->getAttribute('config');
        $config = is_array($rawConfig) ? $rawConfig : [];
        $rawColors = $dark ? ($config['colors_dark'] ?? ($config['colors'] ?? [])) : ($config['colors'] ?? []);
        $colors = is_array($rawColors) ? $rawColors : [];
        $font = is_array($config['font'] ?? null) ? $config['font'] : [];
        $spacing = is_array($config['spacing'] ?? null) ? $config['spacing'] : [];

        $declarations = [];

        $colorMap = [
            'primary' => '--fp-primary-color',
            'primary_hover' => '--fp-primary-hover',
            'success' => '--fp-success-color',
            'warning' => '--fp-warning-color',
            'error' => '--fp-error-color',
            'text' => '--fp-text-color',
            'muted' => '--fp-muted-color',
            'border' => '--fp-border-color',
            'card_bg' => '--fp-card-bg',
            'header_bg' => '--fp-header-bg',
            'badge_bg' => '--fp-badge-bg',
            'badge_color' => '--fp-badge-color',
        ];

        foreach ($colorMap as $key => $var) {
            if (isset($colors[$key]) && ThemeConfigValidator::isValidColor($colors[$key])) {
                $value = trim($colors[$key]);
                $declarations[] = "  {$var}: {$value};";
            }
        }

        if (isset($font['family']) && ThemeConfigValidator::isValidFontFamily($font['family'])) {
            $value = trim($font['family']);
            $declarations[] = "  --fp-font-family: {$value};";
        }
        if (isset($spacing['radius']) && ThemeConfigValidator::isValidLength($spacing['radius'])) {
            $value = trim($spacing['radius']);
            $declarations[] = "  --fp-radius: {$value};";
        }
        if (isset($spacing['radius_lg']) && ThemeConfigValidator::isValidLength($spacing['radius_lg'])) {
            $value = trim($spacing['radius_lg']);
            $declarations[] = "  --fp-radius-lg: {$value};";
        }
        if (isset($spacing['shadow_sm']) && ThemeConfigValidator::isValidShadow($spacing['shadow_sm'])) {
            $value = trim($spacing['shadow_sm']);
            $declarations[] = "  --fp-shadow-sm: {$value};";
        }
        if (isset($spacing['shadow_md']) && ThemeConfigValidator::isValidShadow($spacing['shadow_md'])) {
            $value = trim($spacing['shadow_md']);
            $declarations[] = "  --fp-shadow-md: {$value};";
        }

        if ($declarations === []) {
            return '';
        }

        $css = ":root {\n".implode("\n", $declarations)."\n}";

        return str_contains($css, '<') || str_contains($css, '>') ? '' : $css;
    }
}
