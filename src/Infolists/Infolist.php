<?php

declare(strict_types=1);

namespace Panelume\Infolists;

use Panelume\Infolists\Entries\Entry;
use Panelume\Schema\Schema;

class Infolist extends Schema
{
    public function schema(array $entries): static
    {
        return $this->components($entries);
    }

    public function entries(array $entries): static
    {
        return $this->components($entries);
    }

    public function toSchema(): array
    {
        $entries = $this->normalizeComponents();

        $hasOrder = false;
        foreach ($this->getComponents() as $component) {
            if ($component instanceof Entry && $component->getOrder() !== null) {
                $hasOrder = true;
                break;
            }
        }

        if ($hasOrder) {
            $ordered = [];
            foreach ($this->getComponents() as $component) {
                if ($component instanceof Entry) {
                    $order = $component->getOrder() ?? 999;
                    $ordered[] = ['component' => $component, 'order' => $order];
                }
            }
            usort($ordered, fn ($a, $b) => $a['order'] <=> $b['order']);
            $entries = array_map(fn ($item) => $item['component']->toSchema(), $ordered);
            $entries = array_values(array_filter($entries));
        }

        return [
            'entries' => $entries,
            'gridColumns' => $this->columns,
        ];
    }
}
