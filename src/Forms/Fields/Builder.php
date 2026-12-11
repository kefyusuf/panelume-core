<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Builder extends Repeater
{
    /** @var BuilderBlock[] */
    private array $blocks = [];

    private string $blockPickerLabel = 'Add Block';

    /** @var list<array{label: string, type: string, defaults?: array<string, mixed>}> */
    private array $presets = [];

    /**
     * @param  BuilderBlock[]  $blocks
     */
    public function blocks(array $blocks): static
    {
        $this->blocks = $blocks;

        return $this;
    }

    public function blockPicker(string $label): static
    {
        $this->blockPickerLabel = $label;

        return $this;
    }

    /**
     * Pre-seeded block sets insertable from the UI (C2).
     *
     * @param  list<array{label: string, type: string, defaults?: array<string, mixed>}>  $presets
     */
    public function presets(array $presets): static
    {
        $this->presets = $presets;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'builder';
    }

    public function toSchema(): array
    {
        $parentSchema = parent::toSchema();

        $blockSchemas = array_map(
            fn (BuilderBlock $block) => $block->toSchema(),
            $this->blocks
        );

        $schema = [
            ...$parentSchema,
            'blocks' => $blockSchemas,
            'blockPickerLabel' => $this->blockPickerLabel,
        ];

        if ($this->presets !== []) {
            $schema['presets'] = $this->presets;
        }

        return $schema;
    }
}
