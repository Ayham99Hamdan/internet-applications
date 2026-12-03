<?php

namespace App\Http\Middleware;

use App\Support\CatalogCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Demo / load-test helper (only when PERF_DEBUG_HEADERS=true).
 * Shows, on every response, how many SQL queries ran and whether the
 * Redis cache was hit, so "before vs after" can be proven with curl.
 */
class PerfDebugHeaders
{
    public function __construct(private CatalogCache $cache)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('perf.debug_headers')) {
            return $next($request);
        }

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        $start = hrtime(true);

        $response = $next($request);


        $response->headers->set('X-DB-Host', DB::selectOne('SELECT @@hostname AS hostname')->hostname);
        $response->headers->set('X-DB-Queries', (string) $queries);
        $response->headers->set('X-Cache-Hits', (string) $this->cache->hits);
        $response->headers->set('X-Cache-Misses', (string) $this->cache->misses);
        $response->headers->set('X-Response-Time-Ms', (string) round((hrtime(true) - $start) / 1e6, 1));

        return $response;
    }



}
