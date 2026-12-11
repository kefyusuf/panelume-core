<?php

declare(strict_types=1);

namespace Panelume\Tables\Summarizers;

/**
 * Server-only summarizer: the resolver closure never serializes into the
 * portable contract — only its type and label do. Values are computed
 * server-side, matching the server-evaluated classification.
 */
class Custom extends Summarizer
{
    /** @var \Closure(mixed, string): mixed */
    private \Closure $resolver;

    /**
     * @param  \Closure(mixed, string): mixed  $resolver
     *                                                    Receives the rows collection (page scope) or the prepared query
     *                                                    builder (all scope) plus the scope string; returns the value.
     */
    public function __construct(string $label, \Closure $resolver)
    {
        parent::__construct();
        $this->label = $label;
        $this->resolver = $resolver;
    }

    public static function make(string $label, \Closure $resolver): static
    {
        return new static($label, $resolver);
    }

    public function type(): string
    {
        return 'custom';
    }

    public function resolve(mixed $source, string $scope): mixed
    {
        return ($this->resolver)($source, $scope);
    }
}
