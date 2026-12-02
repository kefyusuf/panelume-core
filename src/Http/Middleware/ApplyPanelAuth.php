<?php

declare(strict_types=1);

namespace Panelume\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use LogicException;
use Panelume\Access\AccessChannel;
use Panelume\Access\ExecutionContext;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Access\PanelAccessResolver;
use Panelume\Access\PanelAccessResponsePort;
use Panelume\Access\PanelAuthenticationResult;
use Panelume\Access\PanelAuthenticator;
use Panelume\Access\PanelOperation;
use Panelume\Access\PanelOperationRegistry;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteContextResolver;

class ApplyPanelAuth
{
    public const SESSION_MIDDLEWARE_TAG = 'fastpanel.panel-session-middleware';

    public function __construct(
        private PanelRegistry $panelRegistry,
        private ?PanelRouteContextResolver $routeContextResolver = null,
        private ?PanelAuthenticator $authenticator = null,
        private ?PanelAccessResolver $accessResolver = null,
        private ?ExecutionContextHolder $contextHolder = null,
        private ?PanelOperationRegistry $operations = null,
        private ?PanelAccessResponsePort $responsePort = null,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        /** @var Factory|Guard $auth */
        $auth = auth();
        if (! $auth instanceof AuthManager) {
            return $this->handleRequest($request, $next);
        }

        $previousDriver = $auth->getDefaultDriver();
        $previousResolver = $auth->userResolver();

        try {
            return $this->handleRequest($request, $next);
        } finally {
            $auth->setDefaultDriver($previousDriver);
            $auth->resolveUsersUsing($previousResolver);
        }
    }

    private function handleRequest(Request $request, Closure $next): mixed
    {
        $routeContextResolver = $this->routeContextResolver
            ?? new PanelRouteContextResolver($this->panelRegistry, $this->operations);
        $metadata = $routeContextResolver->resolveMetadata($request);

        if ($metadata === null) {
            throw new LogicException('Trusted Panelume route metadata is required before access evaluation.');
        }

        $panel = $routeContextResolver->resolveTrusted($request);
        if ($panel === null) {
            throw new LogicException('Trusted Panelume route metadata did not resolve a panel.');
        }

        $operations = $this->operations;
        $authenticator = $this->authenticator ?? new PanelAuthenticator;
        $authentication = $this->authenticate($request, $panel, $metadata->channel, $authenticator);
        $decision = ($this->accessResolver ?? new PanelAccessResolver)->resolve(
            authentication: $authentication,
            panel: $panel,
            operation: $metadata->operation,
            panelPolicy: $panel->accessPolicy(),
            publicCapable: $operations?->isPublicCapable($metadata->operation) ?? false,
            publicEnabled: $panel->allowsPublicOperation($metadata->operation),
            operationAuthorizer: static fn (?object $actor, PanelOperation $operation): bool => $operations?->authorize($actor, $operation) ?? false,
        );

        if (! $decision->isAllowed()) {
            if ($this->responsePort === null) {
                throw new LogicException('Panel access denial response port is not bound.');
            }

            return $this->responsePort->respond($request, $panel, $decision);
        }

        $holder = $this->contextHolder ?? new ExecutionContextHolder;
        $holder->publish(ExecutionContext::fromAllowedDecision(
            panel: $panel,
            channel: $metadata->channel,
            actor: $authentication->actor(),
            guard: $authentication->guard(),
            operation: $metadata->operation,
            decision: $decision,
        ));

        return $this->withCompatibilityAuth($authentication, function () use ($request, $next, $metadata, $authentication) {
            if ($metadata->channel !== AccessChannel::WebSession || $authentication->actor() === null) {
                return $next($request);
            }

            $middleware = [...app()->tagged(self::SESSION_MIDDLEWARE_TAG)];

            return $middleware === [] ? $next($request) : app(Pipeline::class)->send($request)->through($middleware)->then($next);
        });
    }

    private function authenticate(
        Request $request,
        Panel $panel,
        AccessChannel $channel,
        PanelAuthenticator $authenticator,
    ): PanelAuthenticationResult {
        $guards = $panel->authGuardsFor($channel);

        if ($channel === AccessChannel::HeadlessToken) {
            $authorization = $request->headers->get('Authorization');
            if ($authorization === null) {
                return $authenticator->authenticate($channel);
            }

            $guard = $guards[0] ?? 'fastpanel-unmapped-headless-credential';
            $bearer = $request->bearerToken();
            if ($bearer === null || $bearer === '') {
                return $authenticator->authenticate(
                    channel: $channel,
                    explicitState: PanelAuthenticator::MALFORMED,
                    explicitGuard: $guard,
                );
            }

            if ($guards === []) {
                return $authenticator->authenticate(
                    channel: $channel,
                    explicitState: PanelAuthenticator::INVALID,
                    explicitGuard: $guard,
                );
            }

            foreach ($guards as $candidate) {
                $actor = auth()->guard($candidate)->user();
                if ($actor !== null) {
                    return $authenticator->authenticate(
                        channel: $channel,
                        explicitState: PanelAuthenticator::VALID,
                        explicitActor: $actor,
                        explicitGuard: $candidate,
                    );
                }
            }

            return $authenticator->authenticate(
                channel: $channel,
                explicitState: PanelAuthenticator::INVALID,
                explicitGuard: $guard,
            );
        }

        $guard = $guards[0] ?? null;
        if ($guard === null) {
            return $authenticator->authenticate($channel);
        }

        return $authenticator->authenticate(
            channel: $channel,
            ambientFallbackAllowed: true,
            ambientProbe: static function () use ($guards): array {
                foreach ($guards as $candidate) {
                    $actor = auth()->guard($candidate)->user();
                    if ($actor !== null) {
                        return ['state' => PanelAuthenticator::VALID, 'actor' => $actor, 'guard' => $candidate];
                    }
                }

                return ['state' => PanelAuthenticator::ABSENT, 'actor' => null, 'guard' => null];
            },
        );
    }

    private function withCompatibilityAuth(PanelAuthenticationResult $authentication, Closure $next): mixed
    {
        $guard = $authentication->guard();
        if ($guard === null) {
            return $next();
        }

        /** @var Factory|Guard $auth */
        $auth = auth();
        if (! $auth instanceof AuthManager) {
            return $next();
        }

        $auth->shouldUse($guard);

        return $next();
    }

    public static function pathMatchesPrefix(string $fullPath, string $prefix): bool
    {
        $prefix = trim($prefix, '/');

        if ($prefix === '') {
            return true;
        }

        return $fullPath === $prefix || str_starts_with($fullPath, $prefix.'/');
    }
}
