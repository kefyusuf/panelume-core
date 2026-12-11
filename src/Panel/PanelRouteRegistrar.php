<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Closure;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Panelume\Access\AccessChannel;
use Panelume\Access\PanelOperation;
use Panelume\Access\PanelOperationRegistry;
use Panelume\Access\PanelRouteMetadata;
use Panelume\Http\Controllers\TranslationController;
use Panelume\Http\Middleware\ApplyPanelAuth;
use Panelume\Theme\ThemeMiddleware;

class PanelRouteRegistrar
{
    private PanelOperationRegistry $operations;

    private ?PanelOperation $translationsOperation = null;

    /** @var array<string, PanelOperation> */
    private array $registeredOperations = [];

    public function __construct(
        private PanelApiRouteRegistrar $apiRouteRegistrar,
        private PanelAuthRouteRegistrar $authRouteRegistrar,
        private PanelPageRouteRegistrar $pageRouteRegistrar,
        private PanelViewRouteRegistrar $viewRouteRegistrar,
        ?PanelOperationRegistry $operations = null,
    ) {
        $this->operations = $operations ?? new PanelOperationRegistry;
    }

    public function register(Panel $panel): void
    {
        $middleware = $this->protectedMiddleware($panel);

        if (! in_array(ThemeMiddleware::class, $middleware, true)) {
            $middleware[] = ThemeMiddleware::class;
        }

        if ($panel->authEnabled()) {
            $this->authRouteRegistrar->register($panel, $this);
        }

        Route::group(['prefix' => $panel->prefix, 'middleware' => $middleware], function () use ($panel) {
            $this->attachAccessMetadata(
                Route::get('/api/translations/{locale}', [TranslationController::class, 'index']),
                $panel,
                $this->channel($panel),
                $this->translationsOperation(),
            );
            $this->apiRouteRegistrar->register($panel, $this);

            if (!$panel->isHeadless()) {
                $this->viewRouteRegistrar->register($panel, $this);
            }
        });

        Route::group([
            'prefix' => $panel->prefix.'/page',
            'middleware' => $middleware,
        ], function () use ($panel) {
            if (!$panel->isHeadless()) {
                $this->pageRouteRegistrar->register($panel, $this);
            }
        });
    }

    public function attachAccessMetadata(
        IlluminateRoute $route,
        Panel $panel,
        AccessChannel $channel,
        PanelOperation $operation,
    ): IlluminateRoute {
        $action = $route->getAction();
        $action[PanelRouteMetadata::ACTION_KEY] = PanelRouteMetadata::forPanel(
            $panel,
            $channel,
            $operation,
        )->toScalar();
        $route->setAction($action);

        return $route;
    }

    public function operationRegistry(): PanelOperationRegistry
    {
        $this->translationsOperation();

        return $this->operations;
    }

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function coreOperation(
        string $family,
        string $verb,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
    ): PanelOperation {
        $key = "panel.{$family}.{$verb}";

        return $this->registeredOperations[$key] ??= $this->operations->registerCore(
            $family,
            $verb,
            $publicCapable,
            $authorizer,
        );
    }

    public function primePanelOperations(Panel $panel): void
    {
        $this->translationsOperation();
        $this->apiRouteRegistrar->primeResourceReadOperations();
        if (! $panel->isHeadless()) {
            $this->viewRouteRegistrar->prime($this);
            $this->pageRouteRegistrar->prime($this);
        }
        if ($panel->authEnabled()) {
            $this->authRouteRegistrar->prime($panel, $this);
        }
    }

    public function channel(Panel $panel): AccessChannel
    {
        return $panel->isHeadless() ? AccessChannel::HeadlessToken : AccessChannel::WebSession;
    }

    /**
     * First-class registration path for plugin routes.
     *
     * Applies the panel prefix, the protected middleware (auth →
     * ApplyPanelAuth substitution included) and typed access metadata to
     * every route, replacing the per-plugin boilerplate of iterating
     * panels and swapping middleware manually.
     *
     * Each route spec is a list: [methods, uri, action, verb] followed by
     * optional entries — index 4: per-route authorizer closure, index 5:
     * parameter constraints passed to Route::where(). `verb` names the
     * operation ("panel.{family}.{verb}"); the default authorizer requires
     * an authenticated actor.
     *
     * @param  iterable<int, list<mixed>>  $routes
     */
    public function pluginRoutes(Panel $panel, string $family, iterable $routes): void
    {
        Route::middleware($this->protectedMiddleware($panel))
            ->prefix($panel->prefix)
            ->group(function () use ($panel, $family, $routes) {
                foreach ($routes as $spec) {
                    [$methods, $uri, $action] = $spec;
                    $verb = $spec[3];
                    $authorizer = $spec[4] ?? null;
                    $where = $spec[5] ?? [];

                    $route = Route::match((array) $methods, $uri, $action);

                    if ($where !== []) {
                        $route->where($where);
                    }

                    $this->attachAccessMetadata(
                        $route,
                        $panel,
                        $this->channel($panel),
                        $this->coreOperation($family, $verb, authorizer: $authorizer ?? static fn (?object $actor): bool => $actor !== null),
                    );
                }
            });
    }

    /** @return list<string> */
    public function protectedMiddleware(Panel $panel): array
    {
        $middleware = [];

        foreach ($panel->middleware as $configured) {
            if ($configured === 'auth'
                || str_starts_with($configured, 'auth:')
                || $configured === ApplyPanelAuth::class) {
                continue;
            }

            if (! in_array($configured, $middleware, true)) {
                $middleware[] = $configured;
            }
        }

        $middleware[] = ApplyPanelAuth::class;

        return $middleware;
    }

    private function translationsOperation(): PanelOperation
    {
        return $this->translationsOperation ??= $this->coreOperation(
            'translations',
            'read',
            authorizer: static fn (?object $actor): bool => $actor !== null,
        );
    }
}
