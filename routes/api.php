<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route; // PENTING: Import AuthController

// ==========================================
// RUTE PUBLIK (Tidak perlu token)
// ==========================================
// Rute Login ini harus di luar middleware auth:sanctum
Route::post('/login', [AuthController::class, 'login']);

// ==========================================
// RUTE TERLINDUNGI (Wajib pakai token)
// ==========================================
Route::middleware(['auth:sanctum'])->group(function () {

    // Rute untuk mengecek user yang sedang login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Rute Logout (hanya bisa logout jika sudah login/punya token)
    Route::post('/logout', [AuthController::class, 'logout']);

    // --- PERUBAHAN DI SINI ---
    // Kita bungkus rute users dengan middleware role:super-admin
    Route::middleware(['role:super-admin'])->group(function () {
        Route::apiResource('users', UserController::class)->names('api.users');
    });

});
