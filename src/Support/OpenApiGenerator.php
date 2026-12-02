<?php

declare(strict_types=1);

namespace Panelume\Support;

use Panelume\Resources\ResourceRegistry;
use Panelume\Schema\SchemaVersion;

class OpenApiGenerator
{
    public function __construct(
        private ResourceRegistry $registry
    ) {}

    public function generate(): array
    {
        $schemas = [
            'ProblemDocument' => $this->problemDocumentSchema(),
        ];
        $paths = [];

        foreach ($this->registry->all() as $resource) {
            $slug = $resource->slug();
            $model = class_basename($resource->model());
            $table = $resource->getTable();
            $columns = $table->toSchema()['columns'] ?? [];

            $properties = [];

            foreach ($columns as $col) {
                $properties[$col['name']] = [
                    'type' => $this->mapType($col['type']),
                    'description' => $col['label'] ?? $col['name'],
                ];
                if ($col['sortable'] ?? false) {
                    $properties[$col['name']]['x-sortable'] = true;
                }
            }

            $schemas["{$model}Resource"] = [
                'type' => 'object',
                'properties' => $properties,
            ];

            $basePath = PanelPath::url("api/{$slug}");
            $itemPath = "{$basePath}/{id}";
            $actionPath = "{$itemPath}/actions/{action}";

            $paths[$basePath] = [
                'get' => [
                    'summary' => "List {$slug}",
                    'parameters' => [
                        ['name' => 'search', 'in' => 'query', 'schema' => ['type' => 'string']],
                        ['name' => 'sort', 'in' => 'query', 'schema' => ['type' => 'string']],
                        ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        [
                            'name' => 'summary',
                            'in' => 'query',
                            'description' => 'Include column summaries: page = current page rows, all = filtered set. Only returned for columns that declare summarizers.',
                            'schema' => ['type' => 'string', 'enum' => ['page', 'all']],
                        ],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Paginated list of '.$slug],
                    ] + $this->problemResponses(['401', '403', '422']),
                ],
                'post' => [
                    'summary' => "Create {$slug}",
                    'responses' => [
                        '201' => ['description' => 'Created'],
                    ] + $this->problemResponses(['401', '403', '422']),
                ],
            ];

            $paths[$itemPath] = [
                'parameters' => [$this->recordIdParameter(supportsStringKey: true)],
                'get' => [
                    'summary' => "Get {$slug} by ID",
                    'responses' => [
                        '200' => ['description' => 'Single record'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
                'patch' => [
                    'summary' => "Update {$slug}",
                    'responses' => [
                        '200' => ['description' => 'Updated'],
                    ] + $this->problemResponses(['401', '403', '404', '409', '422']),
                ],
                'delete' => [
                    'summary' => "Delete {$slug}",
                    'responses' => [
                        '200' => ['description' => 'Deleted'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
            ];

            $paths[$actionPath] = [
                'get' => [
                    'summary' => "Prepare action on {$slug}",
                    'description' => 'Zero-side-effect prepare metadata. Never executes the action handler.',
                    'parameters' => [
                        $this->recordIdParameter(),
                        ['name' => 'action', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Action prepare payload'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
                'post' => [
                    'summary' => "Execute action on {$slug}",
                    'parameters' => [
                        $this->recordIdParameter(),
                        ['name' => 'action', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Action execution result'],
                    ] + $this->problemResponses(['401', '403', '404', '409', '422']),
                ],
            ];

            $paths[$basePath.'/bulk-actions/{action}'] = [
                'post' => [
                    'summary' => "Execute a bulk action on {$slug}",
                    'description' => 'Runs an action over the selected record ids. The action must declare bulk support.',
                    'parameters' => [
                        ['name' => 'action', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'required' => ['ids'],
                                    'properties' => [
                                        'ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                                        'data' => ['type' => 'object'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Bulk action execution result'],
                    ] + $this->problemResponses(['401', '403', '404', '409', '422']),
                ],
            ];

            $paths[$itemPath.'/field'] = [
                'parameters' => [$this->recordIdParameter()],
                'patch' => [
                    'summary' => "Inline-update a single field of a {$slug} record",
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'field' => ['type' => 'string'],
                                        'value' => ['description' => 'New field value'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Updated record payload'],
                    ] + $this->problemResponses(['401', '403', '404', '409', '422']),
                ],
            ];

            $paths[$itemPath.'/conflict'] = [
                'parameters' => [$this->recordIdParameter()],
                'get' => [
                    'summary' => "Check optimistic-locking state for a {$slug} record",
                    'responses' => [
                        '200' => ['description' => 'Conflict check payload (updatedAt fingerprint)'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
            ];

            $paths[$basePath.'/export/{format}'] = [
                'get' => [
                    'summary' => "Synchronous export of {$slug}",
                    'description' => 'Bounded inline export stream. Use the queued export for large sets.',
                    'parameters' => [
                        ['name' => 'format', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'enum' => ['csv', 'pdf', 'docx', 'xlsx']]],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Export file stream'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
            ];

            $paths[$basePath.'/export/{format}/queue'] = [
                'post' => [
                    'summary' => "Start a queued export of {$slug}",
                    'description' => 'Dispatches a tracked export job (csv, xlsx or pdf) and returns its jobId. Progress via GET /api/jobs/{id} or the SSE job events.',
                    'parameters' => [
                        ['name' => 'format', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'enum' => ['csv', 'xlsx', 'pdf']]],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Export started: {success, message, jobId}'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
            ];

            $paths[$basePath.'/export/{job}/download'] = [
                'get' => [
                    'summary' => "Download a finished queued export of {$slug}",
                    'description' => 'Ownership-checked download for the actor who started the export job.',
                    'parameters' => [
                        ['name' => 'job', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Export file stream'],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
            ];

            $paths[PanelPath::url("api/{parent}/{parentId}/{$slug}")] = [
                'get' => [
                    'summary' => "List nested {$slug} under a parent resource",
                    'description' => 'Nested resources are mounted under their parent slug. {parent} is the parent resource slug, {parentId} its record id.',
                    'parameters' => [
                        ['name' => 'parent', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ['name' => 'parentId', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Paginated list of nested '.$slug],
                    ] + $this->problemResponses(['401', '403', '404']),
                ],
                'post' => [
                    'summary' => "Create a nested {$slug} under a parent resource",
                    'responses' => [
                        '201' => ['description' => 'Created with the parent FK injected'],
                    ] + $this->problemResponses(['401', '403', '404', '422']),
                ],
            ];

            if ($resource->getTable()->isImportable()) {
                $paths[$basePath.'/import/preview'] = [
                    'post' => [
                        'summary' => "Preview CSV import for {$slug}",
                        'description' => 'Zero-side-effect dry run: parses the CSV, validates every row against the resource form and reports per-row errors.',
                        'parameters' => [
                            ['name' => 'mapping', 'in' => 'query', 'description' => 'JSON object mapping CSV header names to resource field names.',
                                'schema' => ['type' => 'string']],
                            ['name' => 'options', 'in' => 'query', 'description' => 'JSON options: delimiter, max_errors.',
                                'schema' => ['type' => 'string']],
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'multipart/form-data' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['file'],
                                        'properties' => [
                                            'file' => ['type' => 'string', 'format' => 'binary'],
                                            'mapping' => ['type' => 'string'],
                                            'options' => ['type' => 'string'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Import preview: columns, mapping, valid/total rows and per-row errors'],
                        ] + $this->problemResponses(['401', '403', '404', '422']),
                    ],
                ];
                $paths[$basePath.'/import'] = [
                    'post' => [
                        'summary' => "Start a queued CSV import for {$slug}",
                        'description' => 'Stores the CSV, dispatches a tracked import job and returns its jobId. Progress via GET /api/jobs/{id} or the SSE job events.',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'multipart/form-data' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['file'],
                                        'properties' => [
                                            'file' => ['type' => 'string', 'format' => 'binary'],
                                            'mapping' => ['type' => 'string'],
                                            'options' => ['type' => 'string'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Import started: {success, message, jobId}'],
                        ] + $this->problemResponses(['401', '403', '404', '422']),
                    ],
                ];
                $paths[$basePath.'/import/{job}/failed-rows'] = [
                    'get' => [
                        'summary' => "Download failed-row CSV for an import on {$slug}",
                        'parameters' => [
                            ['name' => 'job', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'text/csv stream with the failed rows and their errors'],
                        ] + $this->problemResponses(['401', '403', '404']),
                    ],
                ];
            }

            $form = $resource->getForm();
            if ($form) {
                $schemas["{$model}Form"] = [
                    'type' => 'object',
                    'properties' => [],
                ];
            }
        }

        $paths[PanelPath::url('api/global-search')] = [
            'get' => [
                'summary' => 'Global search across authorized resources',
                'description' => 'Aggregates results from every globally searchable resource the actor may view. Requires the query to be at least two characters.',
                'parameters' => [
                    ['name' => 'q', 'in' => 'query', 'required' => true, 'description' => 'Search term (minimum two characters).',
                        'schema' => ['type' => 'string']],
                    ['name' => 'limit', 'in' => 'query', 'description' => "Per-resource result cap (a resource's own globalSearch limit overrides this).",
                        'schema' => ['type' => 'integer']],
                ],
                'responses' => [
                    '200' => ['description' => 'Grouped results: [{resource, label, results: [{id, title, url, details?}]}]'],
                ] + $this->problemResponses(['401', '403']),
            ],
        ];

        return [
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'Panelume API',
                'version' => SchemaVersion::current(),
                'description' => 'Auto-generated API documentation',
            ],
            'paths' => $paths,
            'components' => [
                'schemas' => $schemas,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function recordIdParameter(bool $supportsStringKey = false): array
    {
        return [
            'name' => 'id',
            'in' => 'path',
            'required' => true,
            'description' => 'Record key',
            'schema' => $supportsStringKey
                ? ['oneOf' => [['type' => 'integer'], ['type' => 'string']]]
                : ['type' => 'integer'],
        ];
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, array<string, mixed>>
     */
    private function problemResponses(array $codes): array
    {
        $responses = [];

        foreach ($codes as $code) {
            $responses[$code] = [
                'description' => $this->problemDescription($code),
                'content' => [
                    'application/problem+json' => [
                        'schema' => ['$ref' => '#/components/schemas/ProblemDocument'],
                    ],
                ],
            ];
        }

        return $responses;
    }

    private function problemDescription(string $code): string
    {
        return match ($code) {
            '401' => 'Authentication required (FP_AUTHENTICATION_REQUIRED)',
            '403' => 'Panel or operation forbidden (FP_PANEL_ACCESS_DENIED / FP_OPERATION_FORBIDDEN)',
            '404' => 'Resource or action not found',
            '409' => 'State conflict (FP_STATE_CONFLICT)',
            '422' => 'Validation failed (FP_VALIDATION_FAILED)',
            default => 'Problem document',
        };
    }

    /** @return array<string, mixed> */
    private function problemDocumentSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['type', 'title', 'status', 'detail', 'code', 'request_id'],
            'properties' => [
                'type' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'description' => 'Problem type URI',
                ],
                'title' => [
                    'type' => 'string',
                    'description' => 'Short summary of the problem',
                ],
                'status' => [
                    'type' => 'integer',
                    'description' => 'HTTP status code',
                ],
                'detail' => [
                    'type' => 'string',
                    'description' => 'Human-readable explanation',
                ],
                'code' => [
                    'type' => 'string',
                    'description' => 'Stable machine-readable problem code',
                ],
                'request_id' => [
                    'type' => 'string',
                    'description' => 'Correlation id echoed in X-Request-ID',
                ],
                'message' => [
                    'type' => 'string',
                    'description' => 'Alias of detail for legacy consumers',
                ],
            ],
        ];
    }

    private function mapType(string $columnType): string
    {
        return match ($columnType) {
            'text', 'belongs_to' => 'string',
            'date' => 'string',
            'count', 'has_many' => 'integer',
            default => 'string',
        };
    }
}
