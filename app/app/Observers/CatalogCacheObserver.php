<?php

namespace App\Observers;

use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidates the catalog cache whenever catalog data changes.
 * Registered for Product, Category, Slider and Spatie Media in AppServiceProvider.
 *
 * Media is included because a product image is replaced by deleting the old
 * media row and adding a new one, which does not necessarily touch the product row.
 */
class CatalogCacheObserver
{
    public function __construct(private CatalogCache $cache)
    {
    }

    public function saved(Model $model): void
    {
        $this->cache->bump();
    }

    public function deleted(Model $model): void
    {
        $this->cache->bump();
    }
}
