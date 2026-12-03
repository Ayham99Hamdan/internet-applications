<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Requirement 3: Redis cache + ETag.
 * The cache store is "array" here (same code path as Redis, no server needed).
 */
class CatalogCachingTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'perf.cache.enabled' => true,
            'perf.cache.store' => 'array',
            'perf.etag_enabled' => true,
            'perf.eager_loading' => true,
            'perf.replica.enabled' => false,
        ]);
        Cache::store('array')->flush();

        $this->category = Category::create(['name' => 'Drinks', 'is_active' => true]);
        $this->product = Product::create([
            'name' => 'Tea', 'price' => 10, 'price_dollar' => 1,
            'category_id' => $this->category->id, 'is_active' => true,
        ]);

        Sanctum::actingAs(User::create([
            'f_name' => 'Test', 'l_name' => 'User', 'mobile' => '+963930000099',
            'password' => 'secret123', 'is_active' => true,
        ]));
    }

    private function url(?int $id = null): string
    {
        return '/api/users/products/'.($id ?? $this->product->id);
    }

    public function test_second_read_comes_from_cache(): void
    {
        $cache = app(CatalogCache::class);

        $this->getJson($this->url())->assertOk()->assertJsonPath('data.name', 'Tea');
        $this->assertSame(0, $cache->hits);

        $this->getJson($this->url())->assertOk();
        $this->assertSame(1, $cache->hits, 'second request must be a cache hit');
    }

    public function test_product_edit_is_visible_immediately(): void
    {
        $this->getJson($this->url())->assertJsonPath('data.name', 'Tea');

        $this->product->update(['name' => 'Green Tea']);

        $this->getJson($this->url())->assertOk()->assertJsonPath('data.name', 'Green Tea');
    }

    public function test_new_product_appears_in_category_list_immediately(): void
    {
        $list = '/api/users/products/products-by-category/'.$this->category->id;
        $this->assertCount(1, $this->getJson($list)->assertOk()->json('data'));

        Product::create([
            'name' => 'Coffee', 'price' => 12, 'price_dollar' => 1,
            'category_id' => $this->category->id, 'is_active' => true,
        ]);

        $this->assertCount(2, $this->getJson($list)->json('data'));
    }

    public function test_deactivated_product_disappears_immediately(): void
    {
        $this->getJson($this->url())->assertOk();

        $this->product->update(['is_active' => false]);

        $this->getJson($this->url())->assertStatus(404);
    }

    public function test_not_found_is_not_cached(): void
    {
        $this->getJson($this->url(999999))->assertStatus(404);

        $product = Product::create([
            'name' => 'Late', 'price' => 1, 'price_dollar' => 1,
            'category_id' => $this->category->id, 'is_active' => true,
        ]);

        $this->getJson($this->url($product->id))->assertOk();
    }

    public function test_etag_returns_304_without_body_when_unchanged(): void
    {
        $first = $this->getJson($this->url())->assertOk();
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->assertStringContainsString('private', $first->headers->get('Cache-Control'));

        $second = $this->getJson($this->url(), ['If-None-Match' => $etag]);
        $second->assertStatus(304);
        $this->assertSame('', $second->getContent(), '304 must have no body');
    }

    public function test_etag_changes_after_edit_and_returns_200_with_new_data(): void
    {
        $oldEtag = $this->getJson($this->url())->headers->get('ETag');

        $this->product->update(['name' => 'Black Tea']);

        $res = $this->getJson($this->url(), ['If-None-Match' => $oldEtag]);
        $res->assertOk()->assertJsonPath('data.name', 'Black Tea');
        $this->assertNotSame($oldEtag, $res->headers->get('ETag'));
    }

    public function test_etag_is_not_added_to_write_requests(): void
    {
        $res = $this->postJson('/api/users/orders', []);
        $this->assertNull($res->headers->get('ETag'));
    }

    public function test_cache_switch_off_still_works(): void
    {
        config(['perf.cache.enabled' => false]);

        $this->getJson($this->url())->assertOk()->assertJsonPath('data.name', 'Tea');
        $this->product->update(['name' => 'X1']);
        $this->getJson($this->url())->assertJsonPath('data.name', 'X1');
    }
}
