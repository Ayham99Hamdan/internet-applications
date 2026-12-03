<?php


return [


    'cache' => [
        'enabled' => (bool) env('PERF_CACHE_ENABLED', true),


        'store' => env('PERF_CACHE_STORE', 'redis'),

        'ttl' => [
            'catalog' => (int) env('PERF_CACHE_TTL_CATALOG', 300),
            'product' => (int) env('PERF_CACHE_TTL_PRODUCT', 300),
            'home'    => (int) env('PERF_CACHE_TTL_HOME', 120),
        ],


        'jitter_percent' => (int) env('PERF_CACHE_JITTER_PERCENT', 10),
    ],


    'etag_enabled' => (bool) env('PERF_ETAG_ENABLED', true),


    'eager_loading' => (bool) env('PERF_EAGER_LOADING', true),


    'replica' => [

        'enabled' => (bool) env('PERF_REPLICA_ENABLED', false),


        'pin_seconds' => (int) env('PERF_REPLICA_PIN_SECONDS', 5),
    ],


    'debug_headers' => (bool) env('PERF_DEBUG_HEADERS', false),


    'log_lazy_loading' => (bool) env('PERF_LOG_LAZY_LOADING', false),
];
