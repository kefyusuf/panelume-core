<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

final class ImportReport
{
    public int $supportedFields = 0;

    public int $unsupportedFields = 0;

    /**
     * @var list<array{file: string, line: int, snippet: string, reason: string}>
     */
    public array $todos = [];

    /**
     * @var list<string>
     */
    public array $unsupportedFeatures = [];

    public function markSupported(int $count = 1): void
    {
        $this->supportedFields += max(0, $count);
    }

    public function markUnsupported(int $count = 1): void
    {
        $this->unsupportedFields += max(0, $count);
    }

    public function addTodo(string $file, int $line, string $snippet, string $reason, bool $countAsUnsupported = false): void
    {
        $this->todos[] = [
            'file' => $file,
            'line' => $line,
            'snippet' => $snippet,
            'reason' => $reason,
        ];

        if ($countAsUnsupported) {
            $this->markUnsupported();
        }
    }

    public function addUnsupportedFeature(string $feature, int $count = 1): void
    {
        if (!in_array($feature, $this->unsupportedFeatures, true)) {
            $this->unsupportedFeatures[] = $feature;
        }

        $this->markUnsupported($count);
    }

    public function merge(self $report): void
    {
        $this->supportedFields += $report->supportedFields;
        $this->unsupportedFields += $report->unsupportedFields;
        $this->todos = [...$this->todos, ...$report->todos];

        foreach ($report->unsupportedFeatures as $feature) {
            if (!in_array($feature, $this->unsupportedFeatures, true)) {
                $this->unsupportedFeatures[] = $feature;
            }
        }
    }

    public function todoCount(): int
    {
        return count($this->todos);
    }

    public function coveragePercentage(): float
    {
        $total = $this->supportedFields + $this->unsupportedFields;

        if ($total === 0) {
            return 100.0;
        }

        return ($this->supportedFields / $total) * 100;
    }
}
