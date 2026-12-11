<?php

declare(strict_types=1);

namespace Panelume\Theme;

use Closure;

/**
 * Strict allowlist validator for theme configuration tokens rendered into CSS.
 *
 * Prevents CSS injection and `</style>` breakout (Stored XSS) on both request
 * validation and defense-in-depth CSS generation.
 */
final class ThemeConfigValidator
{
    private const COLOR_HEX_PATTERN = '/\A#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\z/';

    private const COLOR_RGB_COMMA_PATTERN = '/\Argba?\(\s*(?:\d{1,3}%?\s*,\s*){2}\d{1,3}%?(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)\z/i';

    private const COLOR_RGB_SPACE_PATTERN = '/\Argba?\(\s*\d{1,3}%?\s+\d{1,3}%?\s+\d{1,3}%?(?:\s*\/\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)\z/i';

    private const COLOR_HSL_COMMA_PATTERN = '/\Ahsla?\(\s*\d{1,3}(?:\.\d+)?(?:deg|rad|grad|turn)?\s*,\s*\d{1,3}(?:\.\d+)?%\s*,\s*\d{1,3}(?:\.\d+)?%(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)\z/i';

    private const COLOR_HSL_SPACE_PATTERN = '/\Ahsla?\(\s*\d{1,3}(?:\.\d+)?(?:deg|rad|grad|turn)?\s+\d{1,3}(?:\.\d+)?%\s+\d{1,3}(?:\.\d+)?%(?:\s*\/\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)\z/i';

    private const FONT_UNQUOTED_PATTERN = '/\A-?[A-Za-z][A-Za-z0-9\- ]{0,60}\z/';

    private const FONT_SINGLE_QUOTED_PATTERN = "/\A'[A-Za-z0-9][A-Za-z0-9\- ]{0,60}'\z/";

    private const FONT_DOUBLE_QUOTED_PATTERN = '/\A"[A-Za-z0-9][A-Za-z0-9\- ]{0,60}"\z/';

    private const UNSIGNED_LENGTH_PATTERN = '/\A(?:0|\d+(?:\.\d+)?(?:px|rem|em|%))\z/i';

    private const SIGNED_LENGTH_PATTERN = '/\A-?(?:0|\d+(?:\.\d+)?(?:px|rem|em))\z/i';

    private const FORBIDDEN_CSS_PATTERN = '/[<>;{}\\\\]|\/\*|\*\/|@|[\x00-\x1F\x7F]|\b(?:url|expression|behavior)\s*\(|javascript\s*:/i';

    /**
     * Build Laravel validation rules for the `config` payload subtree.
     *
     * @return array<string, mixed>
     */
    public static function configRules(string $rootRule): array
    {
        return [
            'config' => $rootRule,
            'config.colors' => ['nullable', 'array'],
            'config.colors.*' => [self::rule(self::isValidColor(...), 'color')],
            'config.colors_dark' => ['nullable', 'array'],
            'config.colors_dark.*' => [self::rule(self::isValidColor(...), 'color')],
            'config.font' => ['nullable', 'array'],
            'config.font.family' => ['nullable', self::rule(self::isValidFontFamily(...), 'font family')],
            'config.font.*' => ['nullable', self::rule(self::isSafeGenericToken(...), 'font value')],
            'config.spacing' => ['nullable', 'array'],
            'config.spacing.radius' => ['nullable', self::rule(self::isValidLength(...), 'CSS length')],
            'config.spacing.radius_lg' => ['nullable', self::rule(self::isValidLength(...), 'CSS length')],
            'config.spacing.shadow_sm' => ['nullable', self::rule(self::isValidShadow(...), 'CSS box-shadow')],
            'config.spacing.shadow_md' => ['nullable', self::rule(self::isValidShadow(...), 'CSS box-shadow')],
            'config.spacing.*' => ['nullable', self::rule(
                static fn (mixed $value): bool => self::isValidLength($value) || self::isValidShadow($value),
                'spacing value',
            )],
            'config.branding' => ['nullable', 'array'],
            'config.branding.logo_url' => ['nullable', self::rule(self::isValidBrandingUrl(...), 'branding URL')],
            'config.branding.favicon_url' => ['nullable', self::rule(self::isValidBrandingUrl(...), 'branding URL')],
            'config.branding.app_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function isValidColor(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 64 || self::hasForbiddenCssChars($trimmed)) {
            return false;
        }

        if (strtolower($trimmed) === 'transparent') {
            return true;
        }

        return preg_match(self::COLOR_HEX_PATTERN, $trimmed) === 1
            || preg_match(self::COLOR_RGB_COMMA_PATTERN, $trimmed) === 1
            || preg_match(self::COLOR_RGB_SPACE_PATTERN, $trimmed) === 1
            || preg_match(self::COLOR_HSL_COMMA_PATTERN, $trimmed) === 1
            || preg_match(self::COLOR_HSL_SPACE_PATTERN, $trimmed) === 1;
    }

    public static function isValidFontFamily(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 200 || self::hasForbiddenCssChars($trimmed)) {
            return false;
        }

        $parts = explode(',', $trimmed);
        if (count($parts) > 10) {
            return false;
        }

        foreach ($parts as $part) {
            $token = trim($part);
            if ($token === '') {
                return false;
            }

            $matches = preg_match(self::FONT_UNQUOTED_PATTERN, $token) === 1
                || preg_match(self::FONT_SINGLE_QUOTED_PATTERN, $token) === 1
                || preg_match(self::FONT_DOUBLE_QUOTED_PATTERN, $token) === 1;

            if (! $matches) {
                return false;
            }
        }

        return true;
    }

    public static function isValidLength(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 64 || self::hasForbiddenCssChars($trimmed)) {
            return false;
        }

        $parts = preg_split('/\s+/', $trimmed);
        if (! is_array($parts) || count($parts) > 4) {
            return false;
        }

        foreach ($parts as $part) {
            if (preg_match(self::UNSIGNED_LENGTH_PATTERN, $part) !== 1) {
                return false;
            }
        }

        return true;
    }

    public static function isValidShadow(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 256 || self::hasForbiddenCssChars($trimmed)) {
            return false;
        }

        if (strtolower($trimmed) === 'none') {
            return true;
        }

        $layers = self::splitTopLevelCommas($trimmed);
        if ($layers === null || $layers === [] || count($layers) > 4) {
            return false;
        }

        foreach ($layers as $layer) {
            if (! self::isValidShadowLayer(trim($layer))) {
                return false;
            }
        }

        return true;
    }

    public static function isValidBrandingUrl(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > 512) {
            return false;
        }

        if (preg_match('/[\x00-\x1F\x7F<>"\'\s]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, '/')) {
            return ! str_starts_with($trimmed, '//');
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return false;
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
    }

    private static function isSafeGenericToken(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);

        return $trimmed !== ''
            && strlen($trimmed) <= 200
            && ! self::hasForbiddenCssChars($trimmed);
    }

    private static function hasForbiddenCssChars(string $value): bool
    {
        return preg_match(self::FORBIDDEN_CSS_PATTERN, $value) === 1;
    }

    private static function isValidShadowLayer(string $layer): bool
    {
        if ($layer === '') {
            return false;
        }

        $tokens = self::tokenizeShadowLayer($layer);
        if ($tokens === null || $tokens === []) {
            return false;
        }

        $insetCount = 0;
        $lengthCount = 0;
        $colorCount = 0;

        foreach ($tokens as $token) {
            if (strtolower($token) === 'inset') {
                $insetCount++;
                if ($insetCount > 1) {
                    return false;
                }

                continue;
            }

            if (preg_match(self::SIGNED_LENGTH_PATTERN, $token) === 1) {
                $lengthCount++;
                if ($lengthCount > 4) {
                    return false;
                }

                continue;
            }

            if (self::isValidColor($token)) {
                $colorCount++;
                if ($colorCount > 1) {
                    return false;
                }

                continue;
            }

            return false;
        }

        return $lengthCount >= 2 && $lengthCount <= 4;
    }

    /**
     * Split a string on commas outside parentheses. Returns null on unbalanced parentheses.
     *
     * @return list<string>|null
     */
    private static function splitTopLevelCommas(string $value): ?array
    {
        $parts = [];
        $current = '';
        $depth = 0;
        $length = strlen($value);

        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
                if ($depth < 0) {
                    return null;
                }
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        if ($depth !== 0) {
            return null;
        }

        $parts[] = $current;

        return $parts;
    }

    /**
     * Split a shadow layer on whitespace outside parentheses. Returns null on unbalanced parentheses.
     *
     * @return list<string>|null
     */
    private static function tokenizeShadowLayer(string $layer): ?array
    {
        $tokens = [];
        $current = '';
        $depth = 0;
        $length = strlen($layer);

        for ($i = 0; $i < $length; $i++) {
            $char = $layer[$i];
            if ($char === '(') {
                $depth++;
                $current .= $char;
            } elseif ($char === ')') {
                $depth--;
                if ($depth < 0) {
                    return null;
                }
                $current .= $char;
            } elseif (ctype_space($char) && $depth === 0) {
                if ($current !== '') {
                    $tokens[] = $current;
                    $current = '';
                }
            } else {
                $current .= $char;
            }
        }

        if ($depth !== 0) {
            return null;
        }

        if ($current !== '') {
            $tokens[] = $current;
        }

        return $tokens;
    }

    /**
     * @param  Closure(mixed): bool  $predicate
     */
    private static function rule(Closure $predicate, string $label): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($predicate, $label): void {
            if (! $predicate($value)) {
                $fail("The {$attribute} must be a valid {$label}.");
            }
        };
    }
}
