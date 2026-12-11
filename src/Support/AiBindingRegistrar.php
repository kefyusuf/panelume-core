<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Contracts\Foundation\Application;
use Panelume\Ai\AiManager;
use Panelume\Ai\Drivers\AnthropicDriver;
use Panelume\Ai\Drivers\GeminiDriver;
use Panelume\Ai\Drivers\OpenAiDriver;

class AiBindingRegistrar
{
    public function __construct(private Application $app) {}

    public function register(): void
    {
        $this->registerOpenAiDriver();
        $this->registerAnthropicDriver();
        $this->registerGeminiDriver();

        $this->app->singleton(AiManager::class, function ($app) {
            return new AiManager($app);
        });
    }

    private function registerOpenAiDriver(): void
    {
        $this->app->singleton(OpenAiDriver::class, function () {
            $config = config('fastpanel.ai.drivers.openai', []);

            return new OpenAiDriver(
                (string) ($config['api_key'] ?? ''),
                (string) ($config['model'] ?? 'gpt-4o-mini'),
                (string) ($config['base_url'] ?? 'https://api.openai.com/v1'),
            );
        });
    }

    private function registerAnthropicDriver(): void
    {
        $this->app->singleton(AnthropicDriver::class, function () {
            $config = config('fastpanel.ai.drivers.anthropic', []);

            return new AnthropicDriver(
                (string) ($config['api_key'] ?? ''),
                (string) ($config['model'] ?? 'claude-3-5-sonnet-20241022'),
                (string) ($config['base_url'] ?? 'https://api.anthropic.com/v1'),
            );
        });
    }

    private function registerGeminiDriver(): void
    {
        $this->app->singleton(GeminiDriver::class, function () {
            $config = config('fastpanel.ai.drivers.gemini', []);

            return new GeminiDriver(
                (string) ($config['api_key'] ?? ''),
                (string) ($config['model'] ?? 'gemini-1.5-flash'),
                (string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'),
            );
        });
    }
}
