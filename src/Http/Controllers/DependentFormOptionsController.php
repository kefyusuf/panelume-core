<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Forms\Fields\SelectInput;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRequestResolver;

final class DependentFormOptionsController
{
    public function __construct(
        private ResourceRequestResolver $resolver,
        private ExecutionContextHolder $context,
    ) {}

    public function create(Request $request, string $resource): JsonResponse
    {
        return $this->respond($request, $this->resolvePanelResource($resource), null);
    }

    public function edit(Request $request, string $resource, string $id): JsonResponse
    {
        $found = $this->resolvePanelResource($resource);
        $record = $this->resolver->resolveRecord($found, $id);

        return $this->respond($request, $found, $record);
    }

    private function resolvePanelResource(string $slug): Resource
    {
        $resource = $this->resolver->resolveResource($slug);
        abort_unless($this->context->inspect()?->panel->hasResource($resource), 404);

        return $resource;
    }

    private function respond(Request $request, Resource $resource, ?Model $record): JsonResponse
    {
        $input = $request->validate([
            'field' => ['required', 'string', 'max:128'],
            'values' => ['present', 'array', 'max:32'],
        ]);

        $form = $resource->getForm();
        $matches = [];
        foreach ($form?->inputFields($record) ?? [] as $field) {
            if ($field instanceof SelectInput && $field->getName() === $input['field'] && $field->dependencies() !== []) {
                $matches[] = $field;
            }
        }
        abort_unless(count($matches) === 1, 404);

        $select = $matches[0];
        $values = [];
        foreach ($select->dependencies() as $name) {
            $value = $input['values'][$name] ?? null;
            if ((! is_scalar($value) && $value !== null) || (is_string($value) && strlen($value) > 4096)) {
                throw ValidationException::withMessages(['values' => ['Invalid dependency value.']]);
            }
            $values[$name] = $value;
        }

        return response()->json(['options' => (object) $select->resolveOptions($values, $record)])
            ->header('Cache-Control', 'private, no-store');
    }
}
