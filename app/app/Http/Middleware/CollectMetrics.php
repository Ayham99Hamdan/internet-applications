<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CollectMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $start = hrtime(true);

        $response = $next($request);

        $duration = (hrtime(true) - $start) / 1e6;

        $instance = preg_replace(
            '/[^a-zA-Z0-9_]/',
            '_',
            gethostname() ?: 'unknown'
        );

        try {
            $redis = Redis::connection();

            $redis->hincrby(
                "monitoring:{$instance}:requests",
                (string) $response->getStatusCode(),
                1
            );

            $redis->hincrbyfloat(
                "monitoring:{$instance}:duration",
                'sum',
                $duration
            );

            $redis->hincrby(
                "monitoring:{$instance}:duration",
                'count',
                1
            );
        } catch (\Throwable $e) {
            Log::error('Metrics collection failed', [
                'instance' => $instance,
                'message' => $e->getMessage(),
            ]);
        }

        return $response;
    }
}
