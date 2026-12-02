<?php

declare(strict_types=1);

namespace Panelume\Schema;

use Illuminate\Cache\TaggableStore;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Adapter at the schema compile seam. Owns storage policy (tags, forever)
 * without assembling portable payloads.
 */
class SchemaCacheAdapter
{
    public function remember(string $key, callable $compile): array
    {
        /** @var array<string, mixed> */
        return $this->store()->rememberForever($key, $compile);
    }

    protected function store(): Repository
    {
        $store = Cache::getStore();

        if ($store instanceof TaggableStore) {
            return Cache::tags('fastpanel:schema');
        }

        return Cache::store();
    }
}
