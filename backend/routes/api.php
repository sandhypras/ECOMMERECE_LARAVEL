<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\PaymentController;

// --- 1. Public Routes (Auth) ---
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// --- 2. Authenticated Routes (Customer & Admin) ---
Route::middleware('auth:sanctum')->group(function() {

    // Rute untuk Customer (Semua user terautentikasi bisa melihat)
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);

    // Rute Cart (Hanya Customer/User)
    Route::get('cart', [CartController::class, 'index']);
    Route::post('cart', [CartController::class, 'addItem']);
    Route::put('cart/{id}', [CartController::class, 'updateItem']);
    Route::delete('cart/{id}', [CartController::class, 'removeItem']);

    // Rute Payment (Hanya Customer/User)
    Route::post('payments', [PaymentController::class, 'store']);
    Route::get('payments', [PaymentController::class, 'index']); // Index & Show tetap perlu logika isAdmin di Controller

    // --- 3. Admin-Only Routes (Menggunakan Middleware 'admin') ---
    Route::middleware('admin')->group(function() {

        // Product CRUD (kecuali index dan show yang sudah di atas)
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);

        // Category CRUD (kecuali index dan show yang sudah di atas)
        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

        // Admin bisa melihat dan mengupdate pembayaran
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
        Route::put('payments/{payment}', [PaymentController::class, 'update']);
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);
    });
});
