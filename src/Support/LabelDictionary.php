<?php

declare(strict_types=1);

namespace Panelume\Support;

class LabelDictionary
{
    private ?string $apiKey;

    public function __construct(?string $apiKey = null)
    {
        $configured = app()->bound('config') ? config('fastpanel.ai.label_dictionary_key') : null;
        $this->apiKey = $apiKey ?? $configured;
    }

    public function isAvailable(): bool
    {
        return $this->apiKey !== null && $this->apiKey !== '';
    }

    public function enhance(array $analysis): array
    {
        if (!$this->isAvailable()) {
            return $analysis;
        }

        $enhanced = $analysis;

        foreach ($enhanced['columns'] as &$column) {
            $column['label'] = $this->generateLabel($column['name']) ?? $column['label'] ?? $column['name'];
            if (str_contains($column['name'], 'email')) {
                $column['helpText'] = 'The email address of the user.';
            } elseif (str_contains($column['name'], 'status')) {
                $column['helpText'] = 'Current status of the record.';
            } elseif (str_contains($column['name'], 'created_at')) {
                $column['helpText'] = 'When this record was created.';
            }
        }

        return $enhanced;
    }

    private function generateLabel(string $name): ?string
    {
        $labels = [
            'name' => 'Full Name',
            'email' => 'Email Address',
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'phone' => 'Phone Number',
            'status' => 'Status',
            'role' => 'Role',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
            'password' => 'Password',
            'title' => 'Title',
            'slug' => 'Slug',
            'body' => 'Body',
            'content' => 'Content',
            'description' => 'Description',
            'image' => 'Image',
            'avatar' => 'Avatar',
            'url' => 'URL',
        ];

        return $labels[$name] ?? null;
    }
}
