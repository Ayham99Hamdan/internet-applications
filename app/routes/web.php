<?php

use App\Http\Controllers\WEB\AuthController;
use App\Http\Controllers\WEB\OrderController;
use App\Http\Controllers\WEB\ProductController;
use App\Http\Controllers\WEB\SliderController;
use App\Http\Controllers\WEB\UserController;
use Illuminate\Support\Facades\Route;



Route::post('login', [AuthController::class, 'login'])->name('login');

Route::group(['middleware' => ['auth:web']],function () {
    Route::get('/', function () {
    return view('welcome');
    });

    // // Sliders
    Route::get('sliders' , [SliderController::class, 'index'])->name('sliders.index');
    Route::post('sliders/data',[SliderController::class, 'data'])->name('sliders.data');
    Route::get('sliders/create', [SliderController::class, 'create'])->name('sliders.create');
    Route::post('sliders/create' , [SliderController::class , 'store'])->name('sliders.store');
    Route::delete('sliders/{id}', [SliderController::class, 'delete'])->name('sliders.delete');


    // Products
    Route::get('products' , [ProductController::class, 'index'])->name('products.index');
    Route::post('products/data',[ProductController::class, 'data'])->name('products.data');
    Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('products/create' , [ProductController::class , 'store'])->name('products.store');
    Route::get('products/{id}', [ProductController::class, 'edit'])->name('products.edit');
    Route::post('products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{id}', [ProductController::class, 'delete'])->name('products.delete');

    Route::get('products/add-stock-page/{id}', [ProductController::class, 'addStockPage'])->name('products.stock');
    Route::post('products/add-stock/{id}', [ProductController::class, 'addQuantity'])->name('products.addstock');

    Route::get('orders', [OrderController::class ,'index'])->name('orders.index');
    Route::post('orders/data',[OrderController::class, 'data'])->name('orders.data');
    Route::get('orders/success/{id}', [OrderController::class, 'success'])->name('orders.success');
    Route::get('orders/details/{id}', [OrderController::class, 'details'])->name('orders.details');
    Route::post('orders/cancel/{id}', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Users
    Route::get('users', [UserController::class , 'index'])->name('users.index');
    Route::post('users/data', [UserController::class, 'data'])->name('users.data');

});


