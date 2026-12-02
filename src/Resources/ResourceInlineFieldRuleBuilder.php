<?php

declare(strict_types=1);

namespace Panelume\Resources;

class ResourceInlineFieldRuleBuilder
{
    /**
     * @return list<string>
     */
    public function build(Resource $resource, string $field): array
    {
        $table = $resource->getTable();
        $rules = [];

        foreach ($table->toSchema()['columns'] as $column) {
            if ($column['name'] !== $field) {
                continue;
            }

            $editable = $column['editable'] ?? false;
            if (!$editable) {
                return ['prohibited'];
            }

            if (($column['type'] ?? null) === 'number') {
                $rules[] = 'numeric';
            }

            if (($column['type'] ?? null) === 'email') {
                $rules[] = 'email';
            }

            if (!empty($column['selectOptions'])) {
                $rules[] = 'in:'.implode(',', array_keys($column['selectOptions']));
            }

            break;
        }

        $form = $resource->getForm();
        if (!$form) {
            return $rules;
        }

        foreach ($form->toSchema()['fields'] as $formField) {
            if (($formField['name'] ?? '') !== $field) {
                continue;
            }

            if ($formField['required'] ?? false) {
                $rules[] = 'required';
            }

            if ($formField['email'] ?? false) {
                $rules[] = 'email';
            }

            if (($formField['type'] ?? '') === 'number') {
                $rules[] = 'numeric';

                if (isset($formField['min'])) {
                    $rules[] = 'min:'.$formField['min'];
                }

                if (isset($formField['max'])) {
                    $rules[] = 'max:'.$formField['max'];
                }
            }

            break;
        }

        return $rules;
    }
}
