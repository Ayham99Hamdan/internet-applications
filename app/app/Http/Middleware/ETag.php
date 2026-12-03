<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP caching with ETag.
 *
 * 1. After the response is built, we compute a fingerprint (ETag) of its body.
 * 2. The client stores it and sends it back as "If-None-Match" next time.
 * 3. If the fingerprint is still the same, we reply "304 Not Modified" with
 *    NO body, so the data is not sent again. Otherwise a normal 200 with the
 *    new body and the new ETag.
 *
 * Apply it only to GET routes whose body is the same for every user
 * (catalog). The comparison itself is done by Symfony's isNotModified().
 */
class ETag
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('perf.etag_enabled')
            || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)
            || $response->getStatusCode() !== Response::HTTP_OK
            || $response->headers->has('ETag')) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || $content === '') {
            return $response;
        }

        $response->setEtag(md5($content));

        // The client may keep the copy but must ask the server before using it.
        // "private" because the endpoint needs a token (not for shared proxies).
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->setVary('Authorization', false);

        // Turns the response into an empty 304 when If-None-Match matches.
        $response->isNotModified($request);

        return $response;
    }
}
