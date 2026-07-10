<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - GameStore
|--------------------------------------------------------------------------
*/

// ===================== AUTHENTIFICATION =====================
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
});

// ===================== CATALOGUE PUBLIC =====================
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/plateformes', [ProductController::class, 'plateformes']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);

// ===================== COMMANDES (invite ou client connecte) =====================
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/track/{numero}', [OrderController::class, 'track']);
Route::get('/orders/{order}/recu', [OrderController::class, 'recu']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders/mine', [OrderController::class, 'mine']);
});

// ===================== ESPACE AGENT (agent + admin) =====================
Route::middleware(['auth:sanctum', 'role:agent,admin'])->prefix('admin')->group(function () {
    // Produits
    Route::get('/products', [ProductController::class, 'adminIndex']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/{product}', [ProductController::class, 'update']); // POST + _method=PUT pour upload fichier
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive']);

    // Categories
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // Commandes
    Route::get('/orders', [OrderController::class, 'adminIndex']);
    Route::get('/orders/{order}', [OrderController::class, 'adminShow']);
    Route::patch('/orders/{order}/statut', [OrderController::class, 'updateStatus']);
    Route::patch('/orders/{order}/paiement', [OrderController::class, 'updatePaymentStatus']);

    // Clients
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/invites', [ClientController::class, 'invites']);
    Route::get('/clients/historique-invite', [ClientController::class, 'historiqueInvite']);
    Route::get('/clients/{user}/historique', [ClientController::class, 'historique']);
    Route::patch('/clients/{user}/bloquer', [ClientController::class, 'toggleBlock']);
    Route::delete('/clients/{user}', [ClientController::class, 'destroy']);

    // Tableau de bord
    Route::get('/dashboard/stats', [OrderController::class, 'stats']);
});

// ===================== ESPACE ADMIN UNIQUEMENT =====================
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/staff', [AdminController::class, 'index']);
    Route::post('/staff', [AdminController::class, 'store']);
    Route::put('/staff/{user}', [AdminController::class, 'update']);
    Route::patch('/staff/{user}/bloquer', [AdminController::class, 'toggleBlock']);
    Route::delete('/staff/{user}', [AdminController::class, 'destroy']);
    Route::get('/activity-logs', [AdminController::class, 'activityLogs']);
});
