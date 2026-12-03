<?php

namespace App\Http\Controllers\API;

use App\Helpers\ApiResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Support\CatalogCache;
use Illuminate\Http\Request;

/**
 * Catalog endpoints. Requirement 3 changes in this file:
 *  - N+1 fix: images (media) and products are loaded together with the list
 *    instead of one extra query per category / product.
 *  - Redis cache (CatalogCache): the finished JSON array is cached, and is
 *    invalidated by CatalogCacheObserver when a product/category/image changes.
 *  - ETag: applied from routes/API/users.php (middleware "etag").
 */
class ProductController extends Controller
{
    use ApiResponseHelper;

    public function __construct(private CatalogCache $catalog)
    {
    }

    public function index()
    {
        $data = $this->catalog->remember(
            'categories_with_products',
            (int) config('perf.cache.ttl.catalog'),
            function () {
                /** @var Category */
                $categories = Category::with($this->categoryRelations())
                    ->where('is_active', true)
                    ->get();

                return CatalogCache::plain(CategoryResource::collection($categories));
            }
        );

        return $this->okResponse($data);
    }

    public function categories()
    {
        $data = $this->catalog->remember(
            'categories',
            (int) config('perf.cache.ttl.catalog'),
            function () {
                /** @var Category */
                $categories = Category::query()
                    ->when(config('perf.eager_loading'), fn ($query) => $query->with('media'))
                    ->where('is_active', true)
                    ->get();

                return CatalogCache::plain(CategoryResource::collection($categories));
            }
        );

        return $this->okResponse($data);
    }

    public function productsByCategory(int $category_id)
    {
        $data = $this->catalog->remember(
            'category:'.$category_id,
            (int) config('perf.cache.ttl.catalog'),
            function () use ($category_id) {
                /** @var Category */
                $category = Category::with($this->categoryRelations())
                    ->where('id', $category_id)
                    ->get();

                return CatalogCache::plain(CategoryResource::collection($category));
            }
        );

        return $this->okResponse($data);
    }

    /**
     * One product (new endpoint). The ETag middleware lets the app ask
     * "did this product change?" and get an empty 304 when it did not.
     */
    public function show(int $id)
    {
        $data = $this->catalog->remember(
            'product:'.$id,
            (int) config('perf.cache.ttl.product'),
            function () use ($id) {
                /** @var Product|null */
                $product = Product::query()
                    ->when(config('perf.eager_loading'), fn ($query) => $query->with('media'))
                    ->where('is_active', true)
                    ->find($id);

                // null = "not found": returned but never cached.
                return $product ? CatalogCache::plain(ProductResource::make($product)) : null;
            }
        );

        if ($data === null) {
            return $this->notFoundResponse(trans('response.failed'));
        }

        return $this->okResponse($data);
    }

    public function search(Request $request) {

        /** @var Product */

        $products = Product::query()->where('is_active', true)->where('name' , 'like' ,'%' . $request->search_value . '%')->limit(15)->get();

        return $this->okResponse(ProductResource::collection($products));
    }

    /**
     * Relations to load with a category. With eager loading ON the category
     * image, the products and every product image come in 3 queries in total.
     * With it OFF (original behaviour) each category and each product runs its
     * own extra image query: the N+1 problem.
     */
    private function categoryRelations(): array
    {
        if (config('perf.eager_loading')) {
            return [
                'media',
                'products' => fn ($query) => $query->where('is_active', 1)->with('media'),
            ];
        }

        return [
            'products' => fn ($query) => $query->where('is_active', 1),
        ];
    }
}
