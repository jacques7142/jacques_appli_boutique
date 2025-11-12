<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;

// ROUTES PUBLIQUES (page 2 : Inscription/Connexion)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ROUTES PROTÉGÉES PAR JWT (Sanctum)
Route::middleware('auth:sanctum')->group(function () {

    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Gestion des utilisateurs (page 2 : Propriétaire & Admin uniquement)
    Route::middleware('role:proprietaire,administrateur')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // Catégories (page 3)
    Route::apiResource('categories', CategoryController::class);

    // Produits + scan code-barres (page 3)
    Route::apiResource('products', ProductController::class);
    Route::post('products/scan', [ProductController::class, 'scan']);

    // Clients (page 3)
    Route::apiResource('customers', CustomerController::class);

    // Ventes + remboursements (page 3)
    Route::apiResource('sales', SaleController::class);
    Route::post('sales/{sale}/refund', [SaleController::class, 'refund']);

    // Rapports PDF/Excel (page 3)
    Route::get('reports/export/pdf', [ReportController::class, 'exportPdf']);
    Route::get('reports/export/excel', [ReportController::class, 'exportExcel']);

    // Notifications FCM (page 3)
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read/{id}', [NotificationController::class, 'markAsRead']);
});