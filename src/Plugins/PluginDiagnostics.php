<?php

declare(strict_types=1);

namespace Panelume\Plugins;

/**
 * Deterministic, visible collection of plugin lifecycle failures (D3, c3).
 */
class PluginDiagnostics
{
    /** @var list<array{plugin: string, hook: string, message: string}> */
    private array $failures = [];

    public function record(string $plugin, string $hook, string $message): void
    {
        $this->failures[] = [
            'plugin' => $plugin,
            'hook' => $hook,
            'message' => $message,
        ];
    }

    public function hasFailures(): bool
    {
        return $this->failures !== [];
    }

    /** @return list<array{plugin: string, hook: string, message: string}> */
    public function all(): array
    {
        return $this->failures;
    }

    /** @return list<array{plugin: string, hook: string, message: string}> */
    public function forPlugin(string $plugin): array
    {
        return array_values(array_filter(
            $this->failures,
            fn (array $row): bool => $row['plugin'] === $plugin,
        ));
    }
}
