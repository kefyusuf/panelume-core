<?php

declare(strict_types=1);

namespace Panelume\Ai;

class AiService
{
    public function __construct(
        private AiManager $manager,
    ) {}

    public function isConfigured(): bool
    {
        return $this->manager->isConfigured();
    }

    public function generate(string $prompt, ?string $fieldContext = null, int $maxTokens = 300): array
    {
        if (!$this->isConfigured()) {
            return ['error' => 'AI not configured. Set the selected AI driver credentials in .env'];
        }

        try {
            $text = $this->manager->driver()->generate($prompt, [
                'field_context' => $fieldContext,
                'max_tokens' => $maxTokens,
            ]);

            return ['content' => trim($text)];
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'AI request failed.'];
        }
    }

    public function generateForField(string $fieldName, string $label, ?string $currentValue, string $context = ''): array
    {
        $prompt = "Generate content for the field '{$label}'";

        if ($currentValue) {
            $prompt .= ". Current value: '{$currentValue}'. Improve or expand it";
        }

        $prompt .= ". Context: {$context}";

        return $this->generate($prompt, 'Form field: '.$label, 200);
    }
}
