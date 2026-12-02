<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class TagsInput extends Field
{
    private array $suggestions = [];

    private int $maxTags = 0;

    private bool $allowDuplicates = false;

    /**
     * @param  array|callable  $suggestions  Array of suggestion strings or a callable returning them
     */
    public function suggestions(array|callable $suggestions): static
    {
        if (is_callable($suggestions)) {
            $suggestions = $suggestions();
        }
        $this->suggestions = $suggestions;

        return $this;
    }

    public function maxTags(int $max): static
    {
        $this->maxTags = $max;

        return $this;
    }

    public function allowDuplicates(bool $allow = true): static
    {
        $this->allowDuplicates = $allow;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'tags';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'suggestions' => $this->suggestions,
            'maxTags' => $this->maxTags,
            'allowDuplicates' => $this->allowDuplicates,
        ];
    }
}
