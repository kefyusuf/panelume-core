<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Support\Arr;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class ResourceRichTextSanitizer
{
    private ?HtmlSanitizer $html = null;

    public function sanitize(array $data, array $fields): array
    {
        foreach ($fields as $field) {
            $type = $field['type'] ?? null;
            $name = $field['name'] ?? null;
            if ($type === 'translatable') {
                $data = $this->sanitize($data, [$field['field']]);
            }

            if (is_string($name) && Arr::has($data, $name)) {
                $value = Arr::get($data, $name);
                if ($type === 'rich_editor') {
                    $this->set($data, $name, $this->sanitizeValue($value));
                } elseif ($type === 'repeater' && is_array($value)) {
                    foreach ($value as $key => $row) {
                        if (is_array($row)) {
                            $value[$key] = $this->sanitize($row, $field['subFields'] ?? []);
                        }
                    }
                    $this->set($data, $name, $value);
                }
            }

            foreach (['fields', 'tabs', 'steps'] as $children) {
                if (is_array($field[$children] ?? null)) {
                    $data = $this->sanitize($data, $field[$children]);
                }
            }
        }

        return $data;
    }

    private function set(array &$data, string $name, mixed $value): void
    {
        if (array_key_exists($name, $data)) {
            $data[$name] = $value;

            return;
        }

        Arr::set($data, $name, $value);
    }

    private function sanitizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->sanitizeValue(...), $value);
        }
        if (! is_string($value)) {
            return $value;
        }

        $this->html ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withMaxInputLength(-1));

        return $this->html->sanitize($value);
    }
}
