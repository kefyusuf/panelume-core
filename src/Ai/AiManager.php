<?php

declare(strict_types=1);

namespace Panelume\Ai;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Panelume\Ai\Contracts\AiDriver;
use Panelume\Ai\Drivers\AnthropicDriver;
use Panelume\Ai\Drivers\GeminiDriver;
use Panelume\Ai\Drivers\OpenAiDriver;
use Panelume\Ai\Drivers\StubDriver;

class AiManager
{
    public function __construct(
        private Container $container,
    ) {}

    public function driver(?string $name = null): AiDriver
    {
        $driver = $name ?? config('fastpanel.ai.default', 'openai');

        return match ($driver) {
            'openai' => $this->container->make(OpenAiDriver::class),
            'anthropic' => $this->container->make(AnthropicDriver::class),
            'gemini' => $this->container->make(GeminiDriver::class),
            'stub' => $this->container->make(StubDriver::class),
            default => throw new InvalidArgumentException("Unsupported AI driver [{$driver}]."),
        };
    }

    public function isConfigured(?string $name = null): bool
    {
        $driver = $name ?? config('fastpanel.ai.default', 'openai');

        // The offline stub needs no credentials by design.
        if ($driver === 'stub') {
            return true;
        }

        $config = config("fastpanel.ai.drivers.{$driver}", []);

        return is_string($config['api_key'] ?? null) && $config['api_key'] !== '';
    }
}
