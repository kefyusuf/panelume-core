<?php

declare(strict_types=1);

namespace Panelume\Ai\Drivers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Panelume\Ai\Contracts\AiDriver;

class OpenAiDriver implements AiDriver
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
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(60)->post($this->endpoint(), $this->payload($prompt, $context));

        $response->throw();

        $content = data_get($response->json(), 'choices.0.message.content');

        return trim($this->stringifyContent($content));
    }

    public function stream(string $prompt, array $context = []): iterable
    {
        if ($this->apiKey === '') {
            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'text/event-stream',
        ])->withOptions(['stream' => true])->timeout(0)->post($this->endpoint(), [
            ...$this->payload($prompt, $context),
            'stream' => true,
        ]);

        $response->throw();

        foreach ($this->sseDataLines($response) as $line) {
            if ($line === '[DONE]') {
                break;
            }

            $payload = json_decode($line, true);
            if (!is_array($payload)) {
                continue;
            }

            $chunk = data_get($payload, 'choices.0.delta.content');
            $text = trim($this->stringifyContent($chunk));

            if ($text !== '') {
                yield $text;
            }
        }
    }

    public function name(): string
    {
        return 'openai';
    }

    private function endpoint(): string
    {
        $baseUrl = rtrim($this->baseUrl, '/');

        if (str_ends_with($baseUrl, '/chat/completions')) {
            return $baseUrl;
        }

        return $baseUrl.'/chat/completions';
    }

    private function payload(string $prompt, array $context): array
    {
        return [
            'model' => $this->model,
            'messages' => $this->messages($prompt, $context),
            'max_tokens' => $context['max_tokens'] ?? 300,
            'temperature' => $context['temperature'] ?? 0.7,
        ];
    }

    private function messages(string $prompt, array $context): array
    {
        $systemPrompt = $context['system_prompt']
            ?? 'You are a helpful administrative assistant generating content for a web application. Respond with only the generated content, no explanations or markdown formatting.';

        $userPrompt = $prompt;

        if (!empty($context['context'])) {
            $userPrompt = "Context: {$context['context']}\n\n{$userPrompt}";
        }

        if (!empty($context['field_context'])) {
            $userPrompt = "{$context['field_context']}\n\n{$userPrompt}";
        }

        return [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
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

    private function stringifyContent(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];

        foreach ($content as $item) {
            $text = data_get($item, 'text');

            if (is_string($text) && $text !== '') {
                $parts[] = $text;
            }
        }

        return implode('', $parts);
    }
}
