<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class KeyValueField extends Field
{
    private string $keyLabel = 'Key';

    private string $valueLabel = 'Value';

    private string $addLabel = 'Add Row';

    public function keyLabel(string $label): static
    {
        $this->keyLabel = $label;

        return $this;
    }

    public function valueLabel(string $label): static
    {
        $this->valueLabel = $label;

        return $this;
    }

    public function addLabel(string $label): static
    {
        $this->addLabel = $label;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'key_value';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'keyLabel' => $this->keyLabel,
            'valueLabel' => $this->valueLabel,
            'addLabel' => $this->addLabel,
        ];
    }
}
