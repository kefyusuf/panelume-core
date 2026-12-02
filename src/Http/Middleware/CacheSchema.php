<?php

declare(strict_types=1);

namespace Panelume\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CacheSchema
{
    /** @return mixed */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $content = $response->getContent();
        $etag = md5($content);

        $response->header('ETag', '"'.$etag.'"');
        $response->header('Cache-Control', 'private, max-age=0, must-revalidate');

        $requestEtag = $request->header('If-None-Match');
        if ($requestEtag === '"'.$etag.'"' || $requestEtag === $etag) {
            return response()->noContent(304);
        }

        return $response;
    }

    public static function key(string $slug, string $type, ?string $tenantId = null): string
    {
        $parts = ['fastpanel:v1:schema', $slug, $type];
        if ($tenantId !== null && $tenantId !== '') {
            $parts[] = "tenant.{$tenantId}";
        }

        return implode(':', $parts);
    }
}
