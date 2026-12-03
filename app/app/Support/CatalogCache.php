<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;


class CatalogCache
{
    public const VERSION_KEY = 'catalog:version';


    public int $hits = 0;
    public int $misses = 0;

    private ?string $version = null;

    public function enabled(): bool
    {
        return (bool) config('perf.cache.enabled');
    }


    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        if (! $this->enabled()) {
            $this->misses++;

            return $callback();
        }

        $fullKey = null;

        try {
            $store = $this->store();
            $fullKey = $this->fullKey($store, $key);
            $cached = $store->get($fullKey);

            if ($cached !== null) {
                $this->hits++;

                return $cached;
            }
        } catch (Throwable $e) {

            Log::warning('CatalogCache read failed, using database: '.$e->getMessage());
            $this->misses++;

            return $callback();
        }

        $this->misses++;
        $value = $callback();

        if ($value !== null) {
            try {
                $store->put($fullKey, $value, $this->withJitter($ttlSeconds));
            } catch (Throwable $e) {
                Log::warning('CatalogCache write failed: '.$e->getMessage());
            }
        }

        return $value;
    }


    public function bump(): void
    {
        try {

            $this->store()->forever(self::VERSION_KEY, (string) hrtime(true));
            $this->version = null;
        } catch (Throwable $e) {

            Log::warning('CatalogCache bump failed (entries will expire by TTL): '.$e->getMessage());
        }
    }


    public static function plain(mixed $resource): array
    {
        return json_decode(json_encode($resource), true) ?? [];
    }

    private function store(): Repository
    {
        return Cache::store((string) config('perf.cache.store'));
    }

    private function fullKey(Repository $store, string $key): string
    {
        if ($this->version === null) {
            $this->version = (string) $store->get(self::VERSION_KEY, '0');
        }


        return 'catalog:'.$this->version.':'.app()->getLocale().':'.$key;
    }

    private function withJitter(int $ttl): int
    {
        $percent = max(0, (int) config('perf.cache.jitter_percent'));

        if ($percent === 0) {
            return $ttl;
        }

        $delta = (int) round($ttl * $percent / 100);

        return max(1, $ttl + random_int(-$delta, $delta));
    }
}
