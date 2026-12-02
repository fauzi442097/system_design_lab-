<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LabController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [LabController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', fn () => redirect()->route('dashboard'));
});

Route::get('/debug', [LabController::class, 'debug'])->name('debug');
Route::get('/health', [LabController::class, 'health'])->name('health');
Route::get('/services', [LabController::class, 'services'])->name('services');
