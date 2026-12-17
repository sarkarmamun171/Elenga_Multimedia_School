<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SuperAdmin\UserController;
use App\Http\Controllers\Api\SuperAdmin\DashboardController;

// Public Routes
Route::post('/login', [AuthController::class, 'login']);

// Authenticated Routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ===== Super Admin =====
Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {

    // Dashboard + Activity Log
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/activity-logs', [DashboardController::class, 'logs']);

    // User Management
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
});

    // ===== Admin (Super Admin-ও ঢুকতে পারবে) =====
    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Admin Dashboard']);
        });
    });

    // ===== Staff =====
    Route::middleware('role:staff')->prefix('staff')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Staff Dashboard']);
        });
    });

    // ===== Student =====
    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Student Dashboard']);
        });
    });
});