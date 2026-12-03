<?php

use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => 'auth:sanctum'], function() {
    Route::get('user-data', [UserController::class, 'getUserData']);
    Route::get('user-notifications', [UserController::class, 'getUserNotifications']);


    Route::prefix('products')->middleware('etag')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('categories' , [ProductController::class, 'categories']);
        Route::get('products-by-category/{category_id}', [ProductController::class, 'productsByCategory']);
        // Declared AFTER the fixed words above, and numeric only, so
        // "categories" is never mistaken for an id.
        Route::get('{id}', [ProductController::class, 'show'])->whereNumber('id');
    });

    Route::post('update-profile', [UserController::class,  'updateProfile']);

    Route::prefix('orders')->group(function () {
        Route::post('/' , [OrderController::class , 'create']);
        Route::get('/', [OrderController::class, 'userOrders']);
        Route::get('/{id}', [OrderController::class, 'orderDetails']);
        Route::post('cancel' , [OrderController::class , 'cancel']);
    });

});

