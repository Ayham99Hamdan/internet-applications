<?php

return [
    'grpc' => [
        'host' => env('INVENTORY_GRPC_HOST', '127.0.0.1'),
        'port' => env('INVENTORY_GRPC_PORT', 50051),
        'timeout' => env('INVENTORY_GRPC_TIMEOUT', 5000),
    ],
];
