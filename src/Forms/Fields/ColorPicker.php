<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class ColorPicker extends Field
{
    private array $presets = [];

    public function presets(array $presets): static
    {
        $this->presets = $presets;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'color';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'swatches' => $this->presets,
        ];
    }
}
