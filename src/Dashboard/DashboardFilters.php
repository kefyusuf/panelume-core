<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

use Panelume\Forms\Form;

/**
 * Phase 14 — dashboard-level filter form shared by all widgets.
 */
final class DashboardFilters
{
    private ?Form $form = null;

    private array $defaultValues = [];

    public function form(Form $form): self
    {
        $this->form = $form;

        return $this;
    }

    /** Register fields via a factory callback: fn (Form $form): Form */
    public function formUsing(callable $factory): self
    {
        $this->form = $factory(new Form);

        return $this;
    }

    /** @param array<string, mixed> $defaults */
    public function defaults(array $defaults): self
    {
        $this->defaultValues = $defaults;

        return $this;
    }

    public function hasSchema(): bool
    {
        return $this->form !== null;
    }

    /** @return list<array<string, mixed>> */
    public function schema(): array
    {
        if ($this->form === null) {
            return [];
        }

        return $this->form->toSchema()['fields'] ?? [];
    }

    /** @return array<string, mixed> */
    public function defaultValues(): array
    {
        return $this->defaultValues;
    }
}
