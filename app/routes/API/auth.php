<?php

use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login' , [UserController::class, 'login']);
Route::post('check-mobile', [UserController::class, 'checkMobile']);
Route::post('register', [UserController::class, 'register']);

Route::middleware('auth:sanctum')->post('logout', [UserController::class , 'logout']);
