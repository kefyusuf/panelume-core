<?php

declare(strict_types=1);

namespace Panelume\Support;

use Panelume\Ai\AiManager;

class AiLabelEnhancer
{
    public function __construct(
        private AiManager $manager,
        private LabelDictionary $fallback,
    ) {}

    public function isAvailable(): bool
    {
        return config('fastpanel.ai.label_enhancer.enabled', false)
            && $this->manager->isConfigured();
    }

    public function enhance(array $analysis): array
    {
        if (!$this->isAvailable()) {
            return $this->fallback->enhance($analysis);
        }

        $columns = $analysis['columns'] ?? [];
        if (!is_array($columns) || $columns === []) {
            return $analysis;
        }

        try {
            $response = trim($this->manager->driver()->generate($this->prompt($columns), [
                'system_prompt' => 'You rename admin field labels and help text. Return JSON only with this shape: {"columns":[{"name":"column_name","label":"Human Label","helpText":"Optional help text"}]}. Do not include markdown.',
                'max_tokens' => 600,
                'temperature' => 0.2,
            ]));

            if ($response === '') {
                return $this->fallback->enhance($analysis);
            }

            $decoded = json_decode($this->extractJson($response), true, 512, JSON_THROW_ON_ERROR);
            $enhancements = $decoded['columns'] ?? null;

            if (!is_array($enhancements)) {
                return $this->fallback->enhance($analysis);
            }

            $lookup = [];

            foreach ($enhancements as $item) {
                $name = $item['name'] ?? null;

                if (is_string($name) && $name !== '') {
                    $lookup[$name] = $item;
                }
            }

            $enhanced = $analysis;

            foreach ($enhanced['columns'] as &$column) {
                $name = $column['name'] ?? null;

                if (!is_string($name) || !isset($lookup[$name])) {
                    continue;
                }

                $label = $lookup[$name]['label'] ?? null;
                $helpText = $lookup[$name]['helpText'] ?? null;

                if (is_string($label) && trim($label) !== '') {
                    $column['label'] = trim($label);
                }

                if (is_string($helpText) && trim($helpText) !== '') {
                    $column['helpText'] = trim($helpText);
                }
            }

            return $enhanced;
        } catch (\Throwable) {
            return $this->fallback->enhance($analysis);
        }
    }

    private function prompt(array $columns): string
    {
        $payload = [];

        foreach ($columns as $column) {
            $payload[] = [
                'name' => $column['name'] ?? null,
                'type' => $column['type'] ?? null,
                'nullable' => $column['nullable'] ?? null,
            ];
        }

        return "Generate concise admin labels and optional help text for these columns:\n".json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function extractJson(string $response): string
    {
        $trimmed = trim($response);

        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $trimmed) ?? $trimmed;
        }

        return trim($trimmed);
    }
}
