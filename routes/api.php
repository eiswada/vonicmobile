<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PollingController;
use App\Http\Controllers\Api\NotifikasiController;

Route::post('/login', [AuthController::class, 'loginUser'])
    ->middleware('throttle:10,1');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

// Route publik
Route::get('/polling', [PollingController::class, 'index']);
Route::get('/polling/{id}/pilihan', [PollingController::class, 'pilihan']);
Route::get('/polling/{id}/hasil', [PollingController::class, 'hasil']);
Route::get('/polling/{id}', [PollingController::class, 'show']);

// Route yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {

    // User
    Route::post('/polling/{id}/vote', [PollingController::class, 'vote']);
    Route::get('/riwayat-voting', [PollingController::class, 'riwayat']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);

    // Notifikasi (User & Admin)
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markReadAll']);
    Route::post('/notifikasi/bulk-delete', [NotifikasiController::class, 'bulkDelete']);
    Route::delete('/notifikasi', [NotifikasiController::class, 'destroyAll']);
    Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markRead']);
    Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'destroy']);
});

if (app()->environment('local')) {
    $loginHandler = function (\Illuminate\Http\Request $r) {
        if ($r->filled('id_token') && !$r->filled('email')) {
            return app(\App\Http\Controllers\Api\AuthController::class)->loginUser($r);
        }

        $data = $r->validate(['email' => 'required|email']);
        $user = \App\Models\User::where('email', $data['email'])
            ->where('role', 'user')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email belum terdaftar sebagai sivitas.',
                'data' => null,
            ], 404);
        }

        if (strtolower((string) ($user->status ?? 'aktif')) !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan oleh admin.',
                'data' => null,
            ], 403);
        }

        try {
            \App\Models\Notifikasi::kirim(
                $user->id_user,
                'Login Berhasil',
                'Anda baru saja masuk ke VONIC Mobile pada ' . now()->format('d M Y, H:i') . ' WIB.',
                '/home'
            );
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Login user berhasil.',
            'data' => [
                'user' => $user,
                'token' => $user->createToken('mobile-dev')->plainTextToken,
            ],
        ]);
    };
    Route::post('/dev-login', $loginHandler);
}
