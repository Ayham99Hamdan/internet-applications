<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use App\Exceptions\InventoryServiceException;
use App\Http\Middleware\CollectMetrics;
use App\Http\Middleware\CorrelationId;
use App\Http\Middleware\ETag;
use App\Http\Middleware\PerfDebugHeaders;
use App\Http\Middleware\ReadYourWrites;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function() {
            Route::get('/metrics', \App\Http\Controllers\Monitoring\MetricsController::class);
            Route::get('/health/metrics', function () {
                return response(
                    "# HELP app_health_status Application health status\n"
                    . "# TYPE app_health_status gauge\n"
                    . "app_health_status 1\n",
                    200,
                    ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']
                );
            });
            Route::group(['prefix' => 'api'], function() {
                Route::middleware(['api'])->prefix('users')->group(base_path('routes/API/users.php'));
                // Route::middleware(['api'])->prefix('drivers')->group(base_path('routes/API/drivers.php'));
                Route::middleware(['api'])->prefix('auth')->group(base_path('routes/API/auth.php'));
            });
        }
    )->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        [
            'middleware' => ['web', 'auth:sanctum'],
        ]
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'etag' => ETag::class,
        ]);


        $middleware->api(prepend: [
            CorrelationId::class,
            CollectMetrics::class,
            PerfDebugHeaders::class,
            ReadYourWrites::class,
        ]);


        $middleware->web(append: [
            CorrelationId::class,
            CollectMetrics::class,
            ReadYourWrites::class,
        ]);
    })->withExceptions(function (Exceptions $exceptions): void {

    $exceptions->render(function (
        InventoryServiceException $exception,
        Request $request
    ) {

        return response()->json([
            'message' => 'Inventory service error.',
            'error' => [
                'code' => $exception->grpcCode,
                'details' => $exception->grpcDetails,
            ],
        ], match ($exception->grpcCode) {
            \Grpc\STATUS_INVALID_ARGUMENT => Response::HTTP_UNPROCESSABLE_ENTITY,
            \Grpc\STATUS_NOT_FOUND => Response::HTTP_NOT_FOUND,
            \Grpc\STATUS_ALREADY_EXISTS => Response::HTTP_CONFLICT,
            \Grpc\STATUS_RESOURCE_EXHAUSTED => Response::HTTP_TOO_MANY_REQUESTS,
            \Grpc\STATUS_FAILED_PRECONDITION => Response::HTTP_CONFLICT,
            \Grpc\STATUS_DEADLINE_EXCEEDED => Response::HTTP_GATEWAY_TIMEOUT,
            \Grpc\STATUS_UNAVAILABLE => Response::HTTP_SERVICE_UNAVAILABLE,
            default => Response::HTTP_BAD_GATEWAY,
        });
    });

})->create();
