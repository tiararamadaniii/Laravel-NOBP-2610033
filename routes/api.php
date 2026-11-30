<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// Endpoint Publik
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint Terproteksi
Route::middleware('auth:sanctum')->group(function () {

    // Melihat profil pengguna
    Route::get('/profile', [AuthController::class, 'profile']);

    // Memperbarui data profil
    Route::put('/profile', [ProfileController::class, 'updateProfile']);

    // Mengganti kata sandi
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

    // Mengunggah foto profil
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

});
