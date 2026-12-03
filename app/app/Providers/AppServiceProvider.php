<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Slider;
use App\Observers\CatalogCacheObserver;
use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobFailed;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogCache::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        foreach ([Product::class, Category::class, Slider::class, Media::class] as $model) {
            $model::observe(CatalogCacheObserver::class);
        }

        if (config('perf.log_lazy_loading')) {
            Model::preventLazyLoading();

            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
                Log::warning(sprintf(
                    'N+1: lazy loading [%s] on [%s]',
                    $relation,
                    $model::class
                ));
            });
        }

        // Queue Worker Monitoring
        Event::listen(JobProcessing::class, function (JobProcessing $event) {
            try {
                $worker = preg_replace(
                    '/[^a-zA-Z0-9_]/',
                    '_',
                    gethostname() ?: 'unknown'
                );

                $key = "monitoring:queue:{$worker}:started";

                Redis::connection()->set(
                    $key,
                    microtime(true)
                );
            } catch (\Throwable $e) {
                Log::error('Queue start metric failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        });

        Event::listen(JobProcessed::class, function (JobProcessed $event) {
            try {
                $redis = Redis::connection();

                $worker = preg_replace(
                    '/[^a-zA-Z0-9_]/',
                    '_',
                    gethostname() ?: 'unknown'
                );

                $key = "monitoring:queue:{$worker}:started";

                $startedAt = $redis->get($key);

                if ($startedAt !== null) {
                    $duration = (microtime(true) - (float) $startedAt) * 1000;

                    $redis->incr("monitoring:queue:{$worker}:processed");

                    $redis->hincrbyfloat(
                        "monitoring:queue:{$worker}:duration",
                        'sum',
                        $duration
                    );

                    $redis->hincrby(
                        "monitoring:queue:{$worker}:duration",
                        'count',
                        1
                    );

                    $redis->del($key);
                }
            } catch (\Throwable $e) {
                Log::error('Queue processed metric failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        });

        Event::listen(JobFailed::class, function (JobFailed $event) {
            try {
                $worker = preg_replace(
                    '/[^a-zA-Z0-9_]/',
                    '_',
                    gethostname() ?: 'unknown'
                );

                Redis::connection()->incr(
                    "monitoring:queue:{$worker}:failed"
                );
            } catch (\Throwable $e) {
                Log::error('Queue failed metric failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        });
    }
}
