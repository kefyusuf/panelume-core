<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;

class TranslationController
{
    /**
     * Return all translations for a given locale as {key: value} JSON.
     * Uses Laravel's translation loader to read from the fastpanel namespace.
     */
    public function index(string $locale): JsonResponse
    {
        if (!in_array($locale, array_keys(config('fastpanel.available_locales', ['en' => 'English'])))) {
            return response()->json(['error' => "Locale '{$locale}' not supported."], 404);
        }

        app()->setLocale($locale);

        $translations = trans('fastpanel::fastpanel');

        if (!is_array($translations)) {
            $translations = [];
        }

        $flattened = $this->flatten($translations);

        return response()->json($flattened);
    }

    /**
     * Flatten a nested array of translations into dot-notation keys.
     *
     * Input:  ['nav' => ['dashboard' => 'Dashboard', 'calendar' => 'Calendar']]
     * Output: ['nav.dashboard' => 'Dashboard', 'nav.calendar' => 'Calendar']
     */
    private function flatten(array $array, string $prefix = ''): array
    {
        $result = [];

        foreach ($array as $key => $value) {
            $fullKey = $prefix !== '' ? "{$prefix}.{$key}" : $key;

            if (is_array($value)) {
                $result = array_merge($result, $this->flatten($value, $fullKey));
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }
}
