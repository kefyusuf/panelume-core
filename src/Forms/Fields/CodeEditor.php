<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use InvalidArgumentException;

class CodeEditor extends Field
{
    private const ALLOWED_THEMES = ['light', 'dark'];

    private string $language = 'javascript';

    private string $theme = 'dark';

    private int $minLines = 10;

    private ?int $maxLines = null;

    public function language(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function theme(string $theme): static
    {
        if (!in_array($theme, self::ALLOWED_THEMES, true)) {
            throw new InvalidArgumentException(
                "Invalid theme '{$theme}'. Allowed values: ".implode(', ', self::ALLOWED_THEMES).'.'
            );
        }

        $this->theme = $theme;

        return $this;
    }

    public function minLines(int $lines): static
    {
        $this->minLines = $lines;

        return $this;
    }

    public function maxLines(int $lines): static
    {
        $this->maxLines = $lines;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'code';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'language' => $this->language,
            'theme' => $this->theme,
            'minLines' => $this->minLines,
            'maxLines' => $this->maxLines,
        ];
    }
}
