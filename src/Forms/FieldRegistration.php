<?php

declare(strict_types=1);

namespace Panelume\Forms;

use Panelume\Forms\Fields\Checkbox;
use Panelume\Forms\Fields\CodeEditor;
use Panelume\Forms\Fields\CountrySelect;
use Panelume\Forms\Fields\DateRangePicker;
use Panelume\Forms\Fields\IconPicker;
use Panelume\Forms\Fields\MarkdownEditor;
use Panelume\Forms\Fields\MediaPicker;
use Panelume\Forms\Fields\MultiFileUpload;
use Panelume\Forms\Fields\Radio;
use Panelume\Forms\Fields\Slider;
use Panelume\Forms\Fields\Timezone;
use Panelume\Forms\Fields\Toggle;
use Panelume\Registries\FieldRegistry;
use Panelume\Tags\Fields\SpatieTagsInput;

class FieldRegistration
{
    public function register(FieldRegistry $registry): void
    {
        $this->registerIfAbsent($registry, 'toggle', Toggle::class);
        $this->registerIfAbsent($registry, 'checkbox', Checkbox::class);
        $this->registerIfAbsent($registry, 'radio', Radio::class);
        $this->registerIfAbsent($registry, 'slider', Slider::class);
        $this->registerIfAbsent($registry, 'timezone', Timezone::class);
        $this->registerIfAbsent($registry, 'icon', IconPicker::class);
        $this->registerIfAbsent($registry, 'country', CountrySelect::class);
        $this->registerIfAbsent($registry, 'markdown', MarkdownEditor::class);
        $this->registerIfAbsent($registry, 'code', CodeEditor::class);
        $this->registerIfAbsent($registry, 'daterange', DateRangePicker::class);
        $this->registerIfAbsent($registry, 'multifile', MultiFileUpload::class);
        // SpatieTagsInput is registered by panelume/tags package when installed
        if (class_exists(SpatieTagsInput::class)) {
            $this->registerIfAbsent($registry, 'spatie_tags', SpatieTagsInput::class);
        }
        $this->registerIfAbsent($registry, 'media', MediaPicker::class);
    }

    private function registerIfAbsent(FieldRegistry $registry, string $type, string $class): void
    {
        $registry->registerDefault($type, $class);
    }
}
