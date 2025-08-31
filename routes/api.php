<?php // routes/api.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\StatsController;

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function() {
  Route::post('/auth/logout', [AuthController::class, 'logout']);
  Route::get('/auth/me', [AuthController::class, 'me']);

  Route::get('/categories', [CategoryController::class, 'index']);
  Route::post('/categories', [CategoryController::class, 'store']); // opsional

  Route::get('/products', [ProductController::class, 'index']);
  Route::post('/products', [ProductController::class, 'store']);
  Route::get('/products/{id}', [ProductController::class, 'show']);
  Route::put('/products/{id}', [ProductController::class, 'update']);
  Route::delete('/products/{id}', [ProductController::class, 'destroy']);

  Route::get('/transactions', [TransactionController::class, 'index']);
  Route::post('/transactions', [TransactionController::class, 'store']);
  Route::get('/transactions/{id}', [TransactionController::class, 'show']);
  Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);
  Route::get('/transactions/{id}/pdf', [TransactionController::class, 'pdf']);

  Route::get('/stats/overview', [StatsController::class, 'overview']);
});
