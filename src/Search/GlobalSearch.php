<?php

declare(strict_types=1);

namespace Panelume\Search;

/**
 * Opt-in global search configuration for a resource (Phase 12 / 17).
 *
 * Returned from `Resource::globalSearch()`. The search itself runs over the
 * table's searchable columns; this definition controls presentation:
 * which attribute becomes the result title, which attributes are attached
 * as detail entries, how many results this resource contributes, the result
 * URL template, and optional result actions.
 */
final class GlobalSearch
{
    /** @var list<string> */
    private array $titleAttributes = [];

    /** @var list<string> */
    private array $detailAttributes = [];

    private ?int $limit = null;

    /** Phase 17 — path template with {id} and {attribute} placeholders. */
    private ?string $resultUrl = null;

    /** @var list<array{name: string, label: string, url?: string, copy?: string}> */
    private array $resultActions = [];

    public static function make(): static
    {
        return new self;
    }

    /**
     * Attributes tried in order (dot-notation supported) to build the result
     * title; falls back to the searchable-column heuristic when empty.
     *
     * @return $this
     */
    public function titleAttributes(string ...$attributes): static
    {
        $this->titleAttributes = array_values($attributes);

        return $this;
    }

    /**
     * Extra attributes rendered as detail entries on each result.
     *
     * @return $this
     */
    public function detailAttributes(string ...$attributes): static
    {
        $this->detailAttributes = array_values($attributes);

        return $this;
    }

    /** Per-resource result cap; overrides the request-wide limit. */
    public function limit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    /**
     * Primary result URL template (panel-relative). Placeholders: `{id}` and
     * any record attribute (`{email}`, `{slug}`, …). Defaults to `{resource}/{id}`.
     *
     * Example: `orders/{id}/edit` or `customers/{slug}`
     */
    public function resultUrl(string $template): static
    {
        $this->resultUrl = $template;

        return $this;
    }

    /**
     * Secondary action on each result (palette shows these next to the title).
     * Portable: either navigate to `url` (same placeholders as resultUrl) or
     * copy a record attribute (`copy`).
     */
    public function resultAction(string $name, string $label, ?string $url = null, ?string $copy = null): static
    {
        $action = ['name' => $name, 'label' => $label];
        if ($url !== null) {
            $action['url'] = $url;
        }
        if ($copy !== null) {
            $action['copy'] = $copy;
        }
        $this->resultActions[] = $action;

        return $this;
    }

    /** @return list<string> */
    public function getTitleAttributes(): array
    {
        return $this->titleAttributes;
    }

    /** @return list<string> */
    public function getDetailAttributes(): array
    {
        return $this->detailAttributes;
    }

    public function getLimit(): ?int
    {
        return $this->limit;
    }

    public function getResultUrl(): ?string
    {
        return $this->resultUrl;
    }

    /** @return list<array{name: string, label: string, url?: string, copy?: string}> */
    public function getResultActions(): array
    {
        return $this->resultActions;
    }
}
