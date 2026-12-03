<?php

use App\Http\Controllers\API\DriverController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function() {

    Route::get('driver-data' , [UserController::class , 'getDriverData']);
    Route::get('get-order-status' , [DriverController::class, 'getOrderStatus']);
    Route::get('get-orders-by-status/{status}', [DriverController::class, 'getOrdersByStatus']);
});
