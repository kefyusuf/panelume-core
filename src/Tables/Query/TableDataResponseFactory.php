<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class TableDataResponseFactory
{
    /**
     * @param  array<string, list<array<string, mixed>>>|null  $summaries  Phase 10
     *                                                                     footer aggregates — omitted from the payload entirely when null so
     *                                                                     default responses keep their shape.
     */
    public function make(LengthAwarePaginator|array $result, ?array $summaries = null): JsonResponse
    {
        if (is_array($result) && array_key_exists('next_cursor', $result)) {
            if ($summaries !== null) {
                $result['summaries'] = $summaries;
            }

            return response()->json($result);
        }

        $payload = [
            'data' => $result->items(),
            'total' => $result->total(),
            'currentPage' => $result->currentPage(),
            'perPage' => $result->perPage(),
        ];

        if ($summaries !== null) {
            $payload['summaries'] = $summaries;
        }

        return response()->json($payload);
    }
}
