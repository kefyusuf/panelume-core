<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Database\Eloquent\Model;
use Panelume\Forms\Form;
use Panelume\Support\Relation as LegacyRelation;

class RelationInputRulesBuilder
{
    public function buildFormRules(Form $form, ?Model $record = null): array
    {
        return $this->buildRulesFromFields($form->toSchema()['fields'], $record !== null);
    }

    public function buildLegacyRules(LegacyRelation $relation, ?Model $record = null): array
    {
        $formSchema = $relation->getFormSchema();
        if (!$formSchema) {
            return [];
        }

        return $this->buildRulesFromFields($formSchema, $record !== null);
    }

    public function extractLegacyPivotData(LegacyRelation $relation, array $data): array
    {
        $formSchema = $relation->getFormSchema();
        if (!$formSchema) {
            return [];
        }

        $pivotData = [];

        foreach ($formSchema as $field) {
            $field = $this->normalizeField($field);
            $name = $field['name'] ?? null;

            if ($name && $name !== 'id' && array_key_exists($name, $data)) {
                $pivotData[$name] = $data[$name];
            }
        }

        return $pivotData;
    }

    private function buildRulesFromFields(array $fields, bool $isUpdate): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $field = $this->normalizeField($field);

            if (!isset($field['name'])) {
                continue;
            }

            $fieldRules = [];
            if ($field['required'] ?? false) {
                $fieldRules[] = $isUpdate ? 'sometimes' : 'required';
            } else {
                $fieldRules[] = 'nullable';
            }
            if ($field['email'] ?? false) {
                $fieldRules[] = 'email';
            }
            if (($field['type'] ?? '') === 'number') {
                $fieldRules[] = 'numeric';
                if (isset($field['min'])) {
                    $fieldRules[] = 'min:'.$field['min'];
                }
                if (isset($field['max'])) {
                    $fieldRules[] = 'max:'.$field['max'];
                }
            }

            $rules[$field['name']] = implode('|', $fieldRules);
        }

        return $rules;
    }

    private function normalizeField(mixed $field): array
    {
        if (is_object($field) && method_exists($field, 'toSchema')) {
            return $field->toSchema();
        }

        return is_array($field) ? $field : [];
    }
}
