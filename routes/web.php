<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\Teacher\AuthController;
use App\Http\Controllers\Teacher\DashboardController;
use App\Http\Controllers\Teacher\ModuleController;
use App\Http\Middleware\EnsureTeacher;
use Illuminate\Support\Facades\Route;

// Siswa (tanpa login)
Route::get('/', [ChatController::class, 'index']);
Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:20,1');
Route::post('/chat/{log}/rating', [ChatController::class, 'rate'])->middleware('throttle:30,1');
Route::post('/quiz', [QuizController::class, 'generate'])->middleware('throttle:10,1');
Route::post('/quiz/result', [QuizController::class, 'result'])->middleware('throttle:20,1');

// Guru
Route::prefix('guru')->group(function () {
    Route::get('masuk', [AuthController::class, 'form']);
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('keluar', [AuthController::class, 'logout']);

    Route::middleware(EnsureTeacher::class)->group(function () {
        Route::get('/', [DashboardController::class, 'index']);
        Route::post('log/{log}/review', [DashboardController::class, 'review']);

        Route::get('materi', [ModuleController::class, 'index']);
        Route::post('materi', [ModuleController::class, 'store']);
        Route::post('materi/{module}/setuju', [ModuleController::class, 'toggle']);
        Route::post('materi/{module}/indeks-ulang', [ModuleController::class, 'reindex']);
        Route::delete('materi/{module}', [ModuleController::class, 'destroy']);
    });
});
