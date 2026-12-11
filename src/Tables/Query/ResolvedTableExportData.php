<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

class ResolvedTableExportData
{
    public function __construct(
        public readonly array $headers,
        public readonly array $columnNames,
        public readonly Collection|LazyCollection $records,
    ) {}
}
