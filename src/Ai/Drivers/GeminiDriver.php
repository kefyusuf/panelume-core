<?php

declare(strict_types=1);

namespace Panelume\Ai\Drivers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Panelume\Ai\Contracts\AiDriver;

class GeminiDriver implements AiDriver
{
    public function __construct(
        private string $apiKey,
        private string $model,
        private string $baseUrl,
    ) {}

    public function generate(string $prompt, array $context = []): string
    {
        if ($this->apiKey === '') {
            return '';
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->timeout(60)->post($this->endpoint('generateContent'), $this->payload($prompt, $context));

        $response->throw();

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        $texts = [];

        foreach ($parts as $part) {
            $text = data_get($part, 'text');

            if (is_string($text) && $text !== '') {
                $texts[] = $text;
            }
        }

        return trim(implode('', $texts));
    }

    public function stream(string $prompt, array $context = []): iterable
    {
        if ($this->apiKey === '') {
            return;
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'text/event-stream',
        ])->withOptions(['stream' => true])->timeout(0)->post($this->endpoint('streamGenerateContent', 'alt=sse'), $this->payload($prompt, $context));

        $response->throw();

        foreach ($this->sseDataLines($response) as $line) {
            $payload = json_decode($line, true);
            if (!is_array($payload)) {
                continue;
            }

            $parts = data_get($payload, 'candidates.0.content.parts', []);

            foreach ($parts as $part) {
                $text = trim((string) data_get($part, 'text', ''));

                if ($text !== '') {
                    yield $text;
                }
            }
        }
    }

    public function name(): string
    {
        return 'gemini';
    }

    private function endpoint(string $method, ?string $query = null): string
    {
        $baseUrl = rtrim($this->baseUrl, '/');
        $url = "{$baseUrl}/models/{$this->model}:{$method}?key={$this->apiKey}";

        if ($query === null || $query === '') {
            return $url;
        }

        return "{$url}&{$query}";
    }

    private function payload(string $prompt, array $context): array
    {
        $userPrompt = $prompt;

        if (!empty($context['context'])) {
            $userPrompt = "Context: {$context['context']}\n\n{$userPrompt}";
        }

        if (!empty($context['field_context'])) {
            $userPrompt = "{$context['field_context']}\n\n{$userPrompt}";
        }

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'maxOutputTokens' => $context['max_tokens'] ?? 300,
                'temperature' => $context['temperature'] ?? 0.7,
            ],
        ];

        if (!empty($context['system_prompt'])) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $context['system_prompt']],
                ],
            ];
        }

        return $payload;
    }

    private function sseDataLines(Response $response): iterable
    {
        $stream = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (!$stream->eof()) {
            $buffer .= $stream->read(1024);

            while (($position = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $position);
                $buffer = substr($buffer, $position + 1);
                $line = trim($line, "\r");

                if (!str_starts_with($line, 'data:')) {
                    continue;
                }

                yield trim(substr($line, 5));
            }
        }

        $buffer = trim($buffer);

        if (str_starts_with($buffer, 'data:')) {
            yield trim(substr($buffer, 5));
        }
    }
}
