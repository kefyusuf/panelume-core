<?php

declare(strict_types=1);

namespace Panelume\Search;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Panelume\Panel\Panel;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\PanelPath;
use Panelume\Support\ResourceAuthorizer;
use Panelume\Tables\Query\TableQueryBuilder;
use Panelume\Tenancy\TenantQueryScope;

/**
 * Aggregates results from tenant-scoped, opted-in resources on the
 * current panel that the actor can list and view.
 *
 * The search runs over each table's searchable columns (dot-notation
 * supported); `Resource::globalSearch()` controls presentation — title
 * attribute, detail attributes and a per-resource result cap. Results are
 * tenant-scoped through TenantQueryScope.
 */
class GlobalSearchRequestHandler
{
    private ResourceRegistry $registry;

    private ResourceAuthorizer $authorizer;

    private TenantQueryScope $tenantScope;

    public function __construct(
        ?ResourceRegistry $registry = null,
        ?ResourceAuthorizer $authorizer = null,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->registry = $registry ?? app(ResourceRegistry::class);
        $this->authorizer = $authorizer ?? app(ResourceAuthorizer::class);
        $this->tenantScope = $tenantScope ?? app(TenantQueryScope::class);
    }

    /**
     * @return list<array{resource: string, label: string, results: list<array<string, mixed>>}>
     */
    public function search(string $query, Panel $panel, ?int $limit = null): array
    {
        if (mb_strlen(trim($query)) < 2) {
            return [];
        }

        $requestLimit = $limit ?? 5;
        $actor = Auth::user();
        $groups = [];

        foreach ($this->registry->all() as $resource) {
            if (! $panel->hasResource($resource)) {
                continue;
            }

            if (! $this->authorizer->allows($actor, 'viewAny', $resource, $panel->id)) {
                continue;
            }

            $definition = $resource->getGlobalSearch();
            if ($definition === null) {
                continue;
            }

            $resourceResults = $this->searchResource($resource, $definition, $query, $requestLimit, $panel, $actor);

            if ($resourceResults !== []) {
                $groups[] = [
                    'resource' => $resource->slug(),
                    'label' => $resource->navigationLabel(),
                    'results' => $resourceResults,
                ];
            }
        }

        return $groups;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchResource(
        Resource $resource,
        GlobalSearch $definition,
        string $term,
        int $requestLimit,
        Panel $panel,
        ?Authenticatable $actor,
    ): array {
        $table = $resource->getTable();
        $builder = new TableQueryBuilder($table);
        $searchableColumns = $builder->getSearchableColumns();

        if ($searchableColumns === []) {
            return [];
        }

        $limit = min(50, max(1, $definition->getLimit() ?? $requestLimit));

        $modelClass = $resource->model();
        /** @var Builder $baseQuery */
        $baseQuery = $this->tenantScope->apply($resource, $modelClass::query());
        $baseQuery->with($builder->getEagerLoads());
        $records = $this->applySearchTerms($baseQuery, $searchableColumns, $term)
            ->limit($limit)
            ->get();

        $results = [];
        /** @var Model $record */
        foreach ($records as $record) {
            if (! $this->authorizer->allows($actor, 'view', $resource, $panel->id, $record)) {
                continue;
            }

            $entry = [
                'id' => $record->getKey(),
                'title' => $this->resolveTitle($record, $definition, $searchableColumns),
                'url' => $this->resolveResultUrl($record, $resource, $definition, $panel),
            ];

            $details = $this->resolveDetails($record, $definition);
            if ($details !== []) {
                $entry['details'] = $details;
            }

            $actions = $this->resolveActions($record, $definition, $panel);
            if ($actions !== []) {
                $entry['actions'] = $actions;
            }

            $results[] = $entry;
        }

        return $results;
    }

    private function resolveResultUrl(Model $record, Resource $resource, GlobalSearch $definition, Panel $panel): string
    {
        $template = $definition->getResultUrl() ?? "{$resource->slug()}/{id}";
        $path = $this->interpolate($template, $record, $resource);

        return PanelPath::url(ltrim($path, '/'), $panel->prefix);
    }

    /**
     * @return list<array{name: string, label: string, url?: string, copy?: string}>
     */
    private function resolveActions(Model $record, GlobalSearch $definition, Panel $panel): array
    {
        $actions = [];

        foreach ($definition->getResultActions() as $action) {
            $entry = [
                'name' => (string) $action['name'],
                'label' => (string) $action['label'],
            ];

            if (isset($action['url'])) {
                $entry['url'] = PanelPath::url(
                    ltrim($this->interpolate((string) $action['url'], $record), '/'),
                    $panel->prefix,
                );
            }

            if (isset($action['copy'])) {
                $value = data_get($record, $action['copy']);
                if ($value !== null) {
                    $entry['copy'] = (string) $value;
                }
            }

            $actions[] = $entry;
        }

        return $actions;
    }

    private function interpolate(string $template, Model $record, ?Resource $resource = null): string
    {
        return (string) preg_replace_callback(
            '/\{([a-zA-Z0-9_]+)\}/',
            function (array $matches) use ($record, $resource): string {
                $key = $matches[1];
                if ($key === 'id') {
                    return (string) $record->getKey();
                }
                if ($key === 'resource' && $resource !== null) {
                    return $resource->slug();
                }
                $value = data_get($record, $key);

                return $value === null ? '' : (string) $value;
            },
            $template,
        );
    }

    /**
     * @param  list<string>  $searchableColumns
     */
    private function applySearchTerms(Builder $query, array $searchableColumns, string $term): Builder
    {
        return $query->where(function (Builder $scoped) use ($searchableColumns, $term) {
            foreach ($searchableColumns as $index => $column) {
                if (str_contains($column, '.')) {
                    [$relation, $field] = explode('.', $column, 2);
                    if ($index === 0) {
                        $scoped->whereRelation($relation, $field, 'like', "%{$term}%");
                    } else {
                        $scoped->orWhereRelation($relation, $field, 'like', "%{$term}%");
                    }

                    continue;
                }

                if ($index === 0) {
                    $scoped->where($column, 'like', "%{$term}%");
                } else {
                    $scoped->orWhere($column, 'like', "%{$term}%");
                }
            }
        });
    }

    /**
     * @param  list<string>  $searchableColumns
     */
    private function resolveTitle(Model $record, GlobalSearch $definition, array $searchableColumns): string
    {
        foreach ($definition->getTitleAttributes() as $attribute) {
            $value = data_get($record, $attribute);
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return (string) ($record->{$this->resolveDisplayColumn($searchableColumns)} ?? $record->getKey());
    }

    /** @return array<string, string> */
    private function resolveDetails(Model $record, GlobalSearch $definition): array
    {
        $details = [];

        foreach ($definition->getDetailAttributes() as $attribute) {
            $value = data_get($record, $attribute);
            if ($value !== null) {
                $details[$attribute] = (string) $value;
            }
        }

        return $details;
    }

    /**
     * @param  list<string>  $searchableColumns
     */
    private function resolveDisplayColumn(array $searchableColumns): string
    {
        $preferred = ['name', 'title', 'label', 'email', 'slug'];

        foreach ($preferred as $column) {
            if (in_array($column, $searchableColumns, true)) {
                return $column;
            }
        }

        return $searchableColumns[0] ?? 'id';
    }
}
