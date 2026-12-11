<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class MarkdownEditor extends Field
{
    private const DEFAULT_TOOLBAR = [
        'bold', 'italic', 'heading', 'link', 'image', 'code', 'quote', 'list', 'table',
    ];

    private array $toolbar = self::DEFAULT_TOOLBAR;

    private ?string $previewUrl = null;

    private ?int $maxLength = null;

    public function toolbar(array $tools): static
    {
        $this->toolbar = $tools;

        return $this;
    }

    public function previewUrl(string $url): static
    {
        $this->previewUrl = $url;

        return $this;
    }

    public function maxLength(int $length): static
    {
        $this->maxLength = $length;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'markdown';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'toolbar' => $this->toolbar,
            'previewUrl' => $this->previewUrl,
            'maxLength' => $this->maxLength,
        ];
    }
}
