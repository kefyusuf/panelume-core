<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Panelume\State\StateFieldRuleBuilder;

class ResourceInputRulesBuilder
{
    public function build(Resource $resource, ?Model $record = null): array
    {
        $form = $resource->getForm();
        if (!$form) {
            return [];
        }

        $rules = [];
        $isUpdate = $record !== null;

        foreach ($form->toSchema()['fields'] as $field) {
            if (!isset($field['name'])) {
                continue;
            }

            $fieldRules = [];
            if ($field['required'] ?? false) {
                $fieldRules[] = $isUpdate ? 'sometimes' : 'required';
            }
            if ($field['email'] ?? false) {
                $fieldRules[] = 'email';
            }
            if (($field['type'] ?? null) === 'number') {
                $fieldRules[] = 'numeric';
                if (isset($field['min'])) {
                    $fieldRules[] = 'min:'.$field['min'];
                }
                if (isset($field['max'])) {
                    $fieldRules[] = 'max:'.$field['max'];
                }
            }

            $rules[$field['name']] = !empty($fieldRules)
                ? implode('|', $fieldRules)
                : 'nullable';
        }

        foreach ($resource->validationRules($record, $form) as $field => $rule) {
            if (isset($rules[$field])) {
                $rules[$field] .= '|'.$rule;
            } else {
                $rules[$field] = $rule;
            }
        }

        foreach (StateFieldRuleBuilder::rulesFor($resource, $record) as $field => $stateRule) {
            $rules[$field] = isset($rules[$field])
                ? $rules[$field].'|'.$stateRule
                : $stateRule;
        }

        return $rules;
    }
}
