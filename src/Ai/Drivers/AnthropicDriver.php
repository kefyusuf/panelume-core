<?php

declare(strict_types=1);

namespace Panelume\Ai\Drivers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Panelume\Ai\Contracts\AiDriver;

class AnthropicDriver implements AiDriver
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

        $response = Http::withHeaders($this->headers())
            ->timeout(60)
            ->post($this->endpoint(), $this->payload($prompt, $context));

        $response->throw();

        $content = data_get($response->json(), 'content', []);
        $parts = [];

        foreach ($content as $item) {
            $text = data_get($item, 'text');

            if (is_string($text) && $text !== '') {
                $parts[] = $text;
            }
        }

        return trim(implode('', $parts));
    }

    public function stream(string $prompt, array $context = []): iterable
    {
        if ($this->apiKey === '') {
            return;
        }

        $response = Http::withHeaders([
            ...$this->headers(),
            'Accept' => 'text/event-stream',
        ])->withOptions(['stream' => true])->timeout(0)->post($this->endpoint(), [
            ...$this->payload($prompt, $context),
            'stream' => true,
        ]);

        $response->throw();

        foreach ($this->sseDataLines($response) as $line) {
            $payload = json_decode($line, true);
            if (!is_array($payload)) {
                continue;
            }

            if (($payload['type'] ?? null) !== 'content_block_delta') {
                continue;
            }

            $text = trim((string) data_get($payload, 'delta.text', ''));

            if ($text !== '') {
                yield $text;
            }
        }
    }

    public function name(): string
    {
        return 'anthropic';
    }

    private function endpoint(): string
    {
        $baseUrl = rtrim($this->baseUrl, '/');

        if (str_ends_with($baseUrl, '/messages')) {
            return $baseUrl;
        }

        return $baseUrl.'/messages';
    }

    private function headers(): array
    {
        return [
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ];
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

        return [
            'model' => $this->model,
            'max_tokens' => $context['max_tokens'] ?? 300,
            'system' => $context['system_prompt']
                ?? 'You are a helpful administrative assistant generating content for a web application. Respond with only the generated content, no explanations or markdown formatting.',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $userPrompt,
                ],
            ],
        ];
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
