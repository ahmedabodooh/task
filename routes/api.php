<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SubscriptionController;


Route::post('/register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/plans', [PlanController::class, 'index']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::post('/plans/{id}/prices', [PlanController::class, 'addPrice']);
});


Route::middleware('auth:sanctum')->group(function () {

    Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);
    Route::post('/pay', [SubscriptionController::class, 'pay']);
    Route::get('/my-subscription', [SubscriptionController::class, 'mySubscription']);
    Route::post('/cancel/{id}', [SubscriptionController::class, 'cancel']);
});
