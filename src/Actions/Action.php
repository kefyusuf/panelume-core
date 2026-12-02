<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Closure;

class Action
{
    private string $name;

    private string $label;

    private bool $danger = false;

    private bool $requiresConfirmation = false;

    private bool $optimistic = false;

    private bool $hostOwned = false;

    private ?string $modalForm = null;

    private bool $bulk = false;

    private ?string $icon = null;

    private bool $authorized = true;

    private ?string $reason = null;

    private ?string $confirmMessage = null;

    private ?Closure $handler = null;

    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function danger(bool $danger = true): static
    {
        $this->danger = $danger;

        return $this;
    }

    public function requiresConfirmation(bool $requires = true): static
    {
        $this->requiresConfirmation = $requires;

        return $this;
    }

    public function optimistic(bool $optimistic = true): static
    {
        $this->optimistic = $optimistic;

        return $this;
    }

    /**
     * Label only: the handler owns its internal authorization.
     * Never an authorization bypass — the exact-operation authorizer still runs.
     */
    public function hostOwned(bool $hostOwned = true): static
    {
        $this->hostOwned = $hostOwned;

        return $this;
    }

    public function authorize(bool $authorized = true, ?string $reason = null): static
    {
        $this->authorized = $authorized;
        $this->reason = $reason;

        return $this;
    }

    public function confirm(?string $message): static
    {
        $this->confirmMessage = $message;

        return $this;
    }

    public function modalForm(string $form): static
    {
        $this->modalForm = $form;

        return $this;
    }

    public function bulk(bool $bulk = true): static
    {
        $this->bulk = $bulk;

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function action(Closure $handler): static
    {
        $this->handler = $handler;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isOptimistic(): bool
    {
        return $this->optimistic;
    }

    /**
     * @param  mixed  $record
     * @return mixed
     */
    public function handle($record, array $data = [])
    {
        if ($this->handler !== null) {
            return ($this->handler)($record, $data);
        }

        return Results\ActionResult::success('Action executed.');
    }

    public function toSchema(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'danger' => $this->danger,
            'requiresConfirmation' => $this->requiresConfirmation,
            'confirm' => $this->confirmMessage,
            'executionMode' => $this->optimistic ? 'optimistic' : 'pessimistic',
            'modalForm' => $this->modalForm,
            'bulk' => $this->bulk,
            'icon' => $this->icon,
            'authorized' => $this->authorized,
            'reason' => $this->reason,
            'visible' => $this->authorized || $this->reason !== null,
            'hostOwned' => $this->hostOwned,
            'authorization' => $this->hostOwned ? 'handler-owned' : 'framework',
        ];
    }
}
