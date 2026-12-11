<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class RequestId
{
    private const ATTRIBUTE = 'fastpanel.request_id';

    public function for(Request $request): string
    {
        $existing = $request->attributes->get(self::ATTRIBUTE);
        if (is_string($existing) && Str::isUuid($existing)) {
            return strtolower($existing);
        }

        $requestId = (string) Str::uuid();
        $request->attributes->set(self::ATTRIBUTE, $requestId);

        return $requestId;
    }
}
