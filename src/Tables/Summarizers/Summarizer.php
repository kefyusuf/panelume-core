<?php

declare(strict_types=1);

namespace Panelume\Tables\Summarizers;

abstract class Summarizer
{
    protected string $label;

    protected ?string $format = null;

    public function __construct()
    {
        $this->label = ucfirst($this->type());
    }

    /** The portable summary type emitted in the v1 table schema. */
    abstract public function type(): string;

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Optional display hint for headless renderers, e.g. "number",
     * "money:USD", "percent". Values themselves are always raw numerics.
     */
    public function format(?string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }

    public function toSchema(): array
    {
        return [
            'type' => $this->type(),
            'label' => $this->label,
            'format' => $this->format,
        ];
    }
}
