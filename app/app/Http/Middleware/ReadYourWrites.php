<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;


class ReadYourWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('perf.replica.enabled')) {
            return $next($request);
        }

        $before = $this->actorKey($request);

        if ($before !== null && $this->isPinned($before)) {
            DB::connection()->useWriteConnectionWhenReading();
        }

        $response = $next($request);

        if (! in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            // The session id can change during the request (admin login).
            $after = $this->actorKey($request);

            foreach (array_unique(array_filter([$before, $after])) as $actor) {
                $this->pin($actor);
            }
        }

        return $response;
    }

    /**
     * Called by LoginAction: the token that was just created must be
     * readable on the very next request, even before the replica has it.
     */
    public static function pinBearer(string $plainTextToken): void
    {
        if (config('perf.replica.enabled')) {
            (new self())->pin('tok:'.sha1($plainTextToken));
        }
    }

    private function actorKey(Request $request): ?string
    {
        $bearer = $request->bearerToken();

        if ($bearer) {
            return 'tok:'.sha1($bearer);
        }

        if ($request->hasSession() && $request->session()->getId()) {
            return 'ses:'.sha1($request->session()->getId());
        }

        return null;
    }

    private function isPinned(string $actor): bool
    {
        try {
            return Cache::store((string) config('perf.cache.store'))->has('replica:pin:'.$actor);
        } catch (Throwable $e) {
            Log::warning('ReadYourWrites check failed, reading from primary: '.$e->getMessage());

            return true;
        }
    }

    private function pin(string $actor): void
    {
        try {
            Cache::store((string) config('perf.cache.store'))
                ->put('replica:pin:'.$actor, 1, max(1, (int) config('perf.replica.pin_seconds')));
        } catch (Throwable $e) {
            Log::warning('ReadYourWrites pin failed: '.$e->getMessage());
        }
    }
}
