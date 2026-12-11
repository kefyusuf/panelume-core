<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

/**
 * Escape hatch for arbitrary Blade-rendered content inside a form.
 *
 * The view is rendered server-side at schema compile time (form schemas are
 * compiled per request, never cached — see ADR-0004), so the HTML arrives in
 * the form payload and the reference renderer injects it as trusted markup.
 * This is the Panelume counterpart of Filament's ViewField: use it for
 * static callouts, rich help blocks, or view-composed embeds that the JSON
 * field vocabulary cannot express. For dynamic/interactive widgets, prefer a
 * renderer plugin (docs/renderer-plugins.md).
 */
class ViewField extends Field
{
    private string $view = '';

    /** @var array<string, mixed> */
    private array $with = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function view(string $view, array $data = []): static
    {
        $this->view = $view;
        $this->with = $data;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'view';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'view' => $this->view,
            'html' => $this->view !== '' ? view($this->view, $this->with)->render() : '',
        ];
    }
}
