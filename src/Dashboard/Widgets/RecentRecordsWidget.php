<?php

declare(strict_types=1);

namespace Panelume\Dashboard\Widgets;

use Panelume\Dashboard\AcceptsDashboardFilters;
use Panelume\Dashboard\AppliesDashboardDateFilter;
use Panelume\Dashboard\Widget;

class RecentRecordsWidget extends Widget implements AcceptsDashboardFilters
{
    use AppliesDashboardDateFilter;

    private string $modelClass;

    private string $displayField;

    private int $limit = 5;

    /** @var list<string>|null extra columns to select */
    private ?array $columns = null;

    public function __construct(string $id, string $label, string $modelClass, string $displayField = 'name')
    {
        parent::__construct($id, $label);
        $this->modelClass = $modelClass;
        $this->displayField = $displayField;
        $this->width = 2;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(1, $limit);

        return $this;
    }

    /** @param list<string> $columns */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    public function render(): array
    {
        return $this->renderWithFilters([]);
    }

    public function renderWithFilters(array $filters): array
    {
        $query = $this->applyDateFilter($this->modelClass, $filters);
        $displayField = $this->displayField;
        $model = $query->getModel();
        if ($displayField === 'name' && ! $model->getConnection()->getSchemaBuilder()->hasColumn($model->getTable(), 'name')) {
            $displayField = $model->getKeyName();
        }
        $select = $this->columns ?? [$displayField, 'created_at'];
        $records = $query->latest()->take($this->limit)->get($select);

        return [
            'type' => 'recent_records',
            'id' => $this->id,
            'label' => $this->label,
            'records' => $records->toArray(),
            'displayField' => $displayField,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
