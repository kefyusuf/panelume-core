<?php

declare(strict_types=1);

namespace Panelume\Forms\Wizard;

use Panelume\Schema\Schema;

class Wizard extends Schema
{
    /** @var Step[] */
    private array $steps = [];

    public function steps(Step ...$steps): static
    {
        $this->steps = array_values($steps);

        return $this;
    }

    public function addStep(Step $step): static
    {
        $this->steps[] = $step;

        return $this;
    }

    /**
     * @return Step[]
     */
    public function getSteps(): array
    {
        return $this->steps;
    }

    public function toSchema(): array
    {
        return [
            'type' => 'wizard',
            'steps' => array_map(fn (Step $s) => $s->toSchema(), $this->steps),
        ];
    }
}
