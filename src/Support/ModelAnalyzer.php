<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ModelAnalyzer
{
    public function analyze(string $modelClass): array
    {
        if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
            return ['class' => $modelClass, 'columns' => [], 'relations' => []];
        }

        $instance = new $modelClass;
        $table = $instance->getTable();
        $columns = Schema::getColumnListing($table);
        $columnTypes = [];

        foreach ($columns as $column) {
            $columnTypes[$column] = Schema::getColumnType($table, $column);
        }

        $relations = $this->detectRelations($instance);

        return [
            'class' => $modelClass,
            'columns' => $columnTypes,
            'relations' => $relations,
        ];
    }

    private function detectRelations(Model $model): array
    {
        $relations = [];
        $reflection = new \ReflectionClass($model);

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === Model::class) {
                continue;
            }

            if ($method->getNumberOfParameters() > 0) {
                continue;
            }

            try {
                $returnType = $method->getReturnType();
                if ($returnType === null) {
                    continue;
                }

                $typeName = $returnType instanceof \ReflectionNamedType ? $returnType->getName() : '';

                $relationTypes = [
                    'Illuminate\Database\Eloquent\Relations\HasOne',
                    'Illuminate\Database\Eloquent\Relations\HasMany',
                    'Illuminate\Database\Eloquent\Relations\BelongsTo',
                    'Illuminate\Database\Eloquent\Relations\BelongsToMany',
                    'Illuminate\Database\Eloquent\Relations\MorphOne',
                    'Illuminate\Database\Eloquent\Relations\MorphMany',
                    'Illuminate\Database\Eloquent\Relations\MorphToMany',
                    'Illuminate\Database\Eloquent\Relations\MorphTo',
                    'Illuminate\Database\Eloquent\Relations\HasOneThrough',
                    'Illuminate\Database\Eloquent\Relations\HasManyThrough',
                ];

                if (in_array($typeName, $relationTypes, true)) {
                    $relations[$method->getName()] = [
                        'type' => class_basename($typeName),
                        'method' => $method->getName(),
                    ];
                }
            } catch (\ReflectionException) {
                continue;
            }
        }

        return $relations;
    }
}
