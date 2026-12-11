<?php

declare(strict_types=1);

namespace Panelume\Panel;

use LogicException;
use Panelume\Access\PanelAccessPolicy;
use Panelume\Access\PanelAccessPolicyIdentity;

class PanelRegistry
{
    private array $panels = [];

    public function register(Panel $panel): void
    {
        $prefix = trim($panel->prefix, '/');
        $existing = $this->panels[$panel->id] ?? null;

        if ($existing !== null && $this->hasSameConfiguration($existing, $panel)) {
            return;
        }

        if ($existing !== null) {
            throw new LogicException("Panel ID [{$panel->id}] is already registered.");
        }

        foreach ($this->panels as $registeredPanel) {
            if (trim($registeredPanel->prefix, '/') === $prefix) {
                throw new LogicException("Panel prefix [{$panel->prefix}] is already registered.");
            }
        }

        $this->panels[$panel->id] = $panel;
    }

    public function findById(string $id): ?Panel
    {
        return $this->panels[$id] ?? null;
    }

    public function findByPrefixOrId(string $value): ?Panel
    {
        // Compatibility-only lookup. Access control must use exact route metadata + findById().
        foreach ($this->panels as $panel) {
            if ($panel->prefix === $value || $panel->id === $value) {
                return $panel;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->panels);
    }

    public function has(string $id): bool
    {
        return isset($this->panels[$id]);
    }

    private function hasSameConfiguration(Panel $existing, Panel $candidate): bool
    {
        return $existing->id === $candidate->id
            && trim($existing->prefix, '/') === trim($candidate->prefix, '/')
            && $existing->middleware === $candidate->middleware
            && $existing->resources === $candidate->resources
            && $existing->pages === $candidate->pages
            && $existing->branding === $candidate->branding
            && $existing->authConfig === $candidate->authConfig
            && $existing->mode === $candidate->mode
            && $existing->channelGuards() === $candidate->channelGuards()
            && $existing->publicOperations() === $candidate->publicOperations()
            && $this->hasSamePolicyIdentity($existing->accessPolicy(), $candidate->accessPolicy());
    }

    private function hasSamePolicyIdentity(PanelAccessPolicy $existing, PanelAccessPolicy $candidate): bool
    {
        if ($existing === $candidate) {
            return true;
        }

        return $existing instanceof PanelAccessPolicyIdentity
            && $candidate instanceof PanelAccessPolicyIdentity
            && $existing::class === $candidate::class
            && hash_equals($existing->securityFingerprint(), $candidate->securityFingerprint());
    }
}
