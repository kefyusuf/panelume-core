<?php

declare(strict_types=1);

namespace Panelume\Dashboard\Widgets;

use Panelume\Dashboard\Widget;

class RecentActionsWidget extends Widget
{
    private array $activities = [];

    public function __construct(string $id, string $label)
    {
        parent::__construct($id, $label);
        $this->width = 2;
    }

    public function activities(array $activities): self
    {
        $this->activities = $activities;

        return $this;
    }

    public function addActivity(string $resource, string $label, string $title, string $time, string $url = ''): self
    {
        $this->activities[] = [
            'resource' => $resource,
            'label' => $label,
            'title' => $title,
            'time' => $time,
            'url' => $url,
        ];

        return $this;
    }

    public function render(): array
    {
        return [
            'type' => 'recent_actions',
            'id' => $this->id,
            'label' => $this->label,
            'width' => $this->width,
            'height' => $this->height,
            'activities' => $this->activities,
        ];
    }
}
