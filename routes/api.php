<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SuperAdmin\UserController;
use App\Http\Controllers\Api\SuperAdmin\DashboardController;
use App\Http\Controllers\Api\SuperAdmin\SettingController;
use App\Http\Controllers\Api\SchoolInfoController;
use App\Http\Controllers\Api\Admin\SchoolClassController;
use App\Http\Controllers\Api\Admin\SectionController;
use App\Http\Controllers\Api\Admin\SubjectController;

// Public Routes
Route::post('/login', [AuthController::class, 'login']);

// Authenticated Routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/school-info', [SchoolInfoController::class, 'show']);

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

    // Settings ও Session
    Route::get('/settings', [SettingController::class, 'show']);
    Route::put('/settings', [SettingController::class, 'update']);
    Route::get('/sessions', [SettingController::class, 'sessions']);
    Route::post('/sessions', [SettingController::class, 'storeSession']);
    Route::patch('/sessions/{session}/set-current', [SettingController::class, 'setCurrent']);
});

    // ===== Admin (Super Admin-ও ঢুকতে পারবে) =====
    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {
             Route::get('/dashboard', function () {
            Route::get('/classes', [SchoolClassController::class, 'index']);
            Route::post('/classes', [SchoolClassController::class, 'store']);
            Route::put('/classes/{class}', [SchoolClassController::class, 'update']);
            Route::delete('/classes/{class}', [SchoolClassController::class, 'destroy']);

            Route::post('/sections', [SectionController::class, 'store']);
            Route::put('/sections/{section}', [SectionController::class, 'update']);
            Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

            Route::get('/subjects', [SubjectController::class, 'index']);
            Route::post('/subjects', [SubjectController::class, 'store']);
            Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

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