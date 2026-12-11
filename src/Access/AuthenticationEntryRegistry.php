<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Routing\Route;
use InvalidArgumentException;
use LogicException;
use Panelume\Http\Controllers\Auth\LoginController;
use Panelume\Panel\Panel;

final class AuthenticationEntryRegistry
{
    /** @var array<string, array<string, array{panel_id: string, operation: string, method: string, uri: string, controller: string, auth_enabled: bool}>> */
    private array $entries = [];

    /** @var array<string, PanelOperation> */
    private array $operations = [];

    public function __construct(
        private readonly PanelOperationRegistry $operationRegistry,
        private readonly AuthenticationEntryDefinitions $definitions,
    ) {}

    public function primePanel(Panel $panel): void
    {
        if (! $panel->authEnabled()) {
            return;
        }

        foreach ($this->definitions->all() as $definition) {
            if (in_array($definition['verb'], ['register', 'register-form'], true) && ! $panel->authRegistrationEnabled()) {
                continue;
            }

            $this->registerCanonical($panel, $definition);
        }

        if ($panel->id === 'admin') {
            $this->registerCanonical($panel, [
                'method' => 'GET',
                'uri' => 'login/{_fastpanel_legacy_alias?}',
                'controller' => [LoginController::class, 'showLoginForm'],
                'verb' => 'login-form',
            ]);
        }
    }

    public function operation(string $verb): PanelOperation
    {
        $this->definitions->forVerb($verb);

        if (! isset($this->operations[$verb])) {
            throw new LogicException("Authentication entry operation [panel.auth.{$verb}] has not been primed.");
        }

        return $this->operations[$verb];
    }

    public function validate(Route $route, Panel $panel, PanelRouteMetadata $metadata): void
    {
        if (! $panel->authEnabled()) {
            throw new InvalidArgumentException("Authentication entry route [{$route->uri()}] belongs to an auth-disabled panel.");
        }

        $methods = array_values(array_diff($route->methods(), ['HEAD']));
        if (count($methods) !== 1) {
            throw new InvalidArgumentException("Authentication entry route [{$route->uri()}] requires one exact HTTP method.");
        }

        $identity = $methods[0].' '.trim($route->uri(), '/').' '.$route->getActionName();
        $manifest = $this->entries[$panel->id][$identity] ?? null;
        if ($manifest === null
            || $manifest['operation'] !== $metadata->operation->canonicalKey()
            || $manifest['panel_id'] !== $metadata->panelId
            || $manifest['auth_enabled'] !== true) {
            throw new InvalidArgumentException("Authentication entry route [{$route->uri()}] does not match the registrar-owned manifest.");
        }
    }

    /** @param array{method: string, uri: string, controller: array{class-string, string}, verb: string} $definition */
    private function registerCanonical(Panel $panel, array $definition): void
    {
        $operation = $this->primeOperation($definition['verb']);
        $manifest = [
            'panel_id' => $panel->id,
            'operation' => $operation->canonicalKey(),
            'method' => $definition['method'],
            'uri' => trim($panel->prefix.'/'.$definition['uri'], '/'),
            'controller' => $definition['controller'][0].'@'.$definition['controller'][1],
            'auth_enabled' => true,
        ];
        $identity = $manifest['method'].' '.$manifest['uri'].' '.$manifest['controller'];
        $existing = $this->entries[$panel->id][$identity] ?? null;
        if ($existing !== null && $existing !== $manifest) {
            throw new LogicException("Authentication entry [{$identity}] conflicts with its canonical manifest.");
        }

        $this->entries[$panel->id][$identity] = $manifest;
    }

    private function primeOperation(string $verb): PanelOperation
    {
        if (isset($this->operations[$verb])) {
            return $this->operations[$verb];
        }

        $key = "panel.auth.{$verb}";
        try {
            return $this->operations[$verb] = $this->operationRegistry->resolve($key);
        } catch (InvalidArgumentException) {
            return $this->operations[$verb] = $this->operationRegistry->registerCore(
                'auth',
                $verb,
                authorizer: static fn (): bool => true,
            );
        }
    }
}
