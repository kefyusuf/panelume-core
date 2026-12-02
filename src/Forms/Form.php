<?php

declare(strict_types=1);

namespace Panelume\Forms;

use Panelume\Forms\Containers\Fieldset;
use Panelume\Forms\Containers\Section;
use Panelume\Forms\Containers\Tab;
use Panelume\Forms\Containers\Tabs;
use Panelume\Forms\Fields\Field;
use Panelume\Forms\Wizard\Wizard;
use Panelume\Schema\Schema;

class Form extends Schema
{
    public function schema(array $fields): static
    {
        return $this->components($fields);
    }

    public function fields(array $fields): static
    {
        return $this->components($fields);
    }

    /** @return iterable<Field> */
    public function inputFields(mixed $record = null): iterable
    {
        yield from $this->collectInputFields($this->getComponents(), $record);
    }

    /** @return iterable<Field> */
    private function collectInputFields(array $components, mixed $record): iterable
    {
        foreach ($components as $component) {
            if ($component instanceof Field) {
                yield $component;
            } elseif ($component instanceof Tabs) {
                yield from $this->collectInputFields($component->getTabs(), $record);
            } elseif ($component instanceof Wizard) {
                yield from $this->collectInputFields($component->getSteps(), $record);
            } elseif ($component instanceof Fieldset || $component instanceof self
                || ($component instanceof Section && ! $component->isHidden($record))
                || ($component instanceof Tab && $component->isVisible($record))) {
                yield from $this->collectInputFields($component->getComponents(), $record);
            }
        }
    }

    public function toSchema(): array
    {
        $schema = [
            'fields' => $this->normalizeComponents(),
        ];

        if ($this->columns !== null) {
            $schema['columns'] = $this->columns;
        }

        return $schema;
    }
}
