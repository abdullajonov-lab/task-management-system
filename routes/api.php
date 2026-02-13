<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskHistoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsManagerOrAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Auth Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('send-code', [AuthController::class, 'sendCode']);
    Route::post('verify-code', [AuthController::class, 'verifyCode']);
    Route::get('google', [AuthController::class, 'googleRedirect']);
    Route::get('google/callback', [AuthController::class, 'googleCallback']);
    Route::post('google', [AuthController::class, 'googleToken']);
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Assignable users (Admin + Manager) — must be before users resource
    Route::middleware(EnsureUserIsManagerOrAdmin::class)->group(function () {
        Route::get('users/assignable', [UserController::class, 'assignable']);
    });

    // Users management (Admin only)
    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::patch('users/{user}/role', [UserController::class, 'updateRole']);
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus']);

        // Global task history (Admin only)
        Route::get('tasks-history', [TaskHistoryController::class, 'globalHistory']);
    });

    // Tasks
    Route::get('tasks', [TaskController::class, 'index']);
    Route::post('tasks', [TaskController::class, 'store']);
    Route::get('tasks/{task}', [TaskController::class, 'show']);
    Route::put('tasks/{task}', [TaskController::class, 'update']);
    Route::delete('tasks/{task}', [TaskController::class, 'destroy']);
    Route::patch('tasks/{task}/assign', [TaskController::class, 'assign']);
    Route::patch('tasks/{task}/unassign', [TaskController::class, 'unassign']);

    // Task comments
    Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index']);
    Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store']);

    // Task history (per task)
    Route::get('tasks/{task}/history', [TaskHistoryController::class, 'taskHistory']);
});
