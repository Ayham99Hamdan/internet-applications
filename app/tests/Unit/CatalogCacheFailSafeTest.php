<?php

namespace Tests\Unit;

use App\Support\CatalogCache;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

/** Requirement 3: if Redis is down the site must keep working (slower, never broken). */
class CatalogCacheFailSafeTest extends TestCase
{
    public function test_redis_down_falls_back_to_the_database_callback(): void
    {
        config(['perf.cache.enabled' => true, 'perf.cache.store' => 'redis']);
        Cache::shouldReceive('store')->andThrow(new RuntimeException('Connection refused'));

        $calls = 0;
        $value = (new CatalogCache())->remember('k', 60, function () use (&$calls) {
            $calls++;

            return ['from' => 'database'];
        });

        $this->assertSame(['from' => 'database'], $value);
        $this->assertSame(1, $calls);
    }

    public function test_bump_does_not_throw_when_redis_is_down(): void
    {
        Cache::shouldReceive('store')->andThrow(new RuntimeException('Connection refused'));

        (new CatalogCache())->bump();

        $this->assertTrue(true);
    }

    public function test_null_is_not_cached(): void
    {
        config(['perf.cache.enabled' => true, 'perf.cache.store' => 'array']);
        $cache = new CatalogCache();
        $calls = 0;

        $cache->remember('missing', 60, function () use (&$calls) { $calls++; return null; });
        $cache->remember('missing', 60, function () use (&$calls) { $calls++; return null; });

        $this->assertSame(2, $calls);
    }

    public function test_ttl_jitter_stays_inside_the_range(): void
    {
        config(['perf.cache.jitter_percent' => 10]);
        $m = new \ReflectionMethod(CatalogCache::class, 'withJitter');
        $m->setAccessible(true);
        $cache = new CatalogCache();

        for ($i = 0; $i < 200; $i++) {
            $ttl = $m->invoke($cache, 300);
            $this->assertGreaterThanOrEqual(270, $ttl);
            $this->assertLessThanOrEqual(330, $ttl);
        }
    }
}
