<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    // User login hanya menggunakan email terdaftar (Google SSO)
    public function loginUser(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $request->id_token,
        ]);

        $payload = $response->ok() ? $response->json() : null;
        $clientId = config('services.google.client_id');

        $isValidToken = is_array($payload)
            && (!$clientId || ($payload['aud'] ?? null) === $clientId)
            && in_array($payload['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
            && isset($payload['exp']) && (int) $payload['exp'] > time();

        if (!$isValidToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid.',
                'data' => null
            ], 401);
        }

        $email = $payload['email'] ?? null;
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (!$email || !$emailVerified || !str_ends_with(strtolower($email), '@mail.ugm.ac.id')) {
            return response()->json([
                'success' => false,
                'message' => 'Gunakan akun Google resmi UGM (@mail.ugm.ac.id) yang terverifikasi.',
                'data' => null
            ], 401);
        }

        $user = User::where('email', $email)
            ->where('role', 'user')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email belum terdaftar. Silakan hubungi admin.',
                'data' => null
            ], 401);
        }

        if (strtolower((string) ($user->status ?? 'aktif')) === 'nonaktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan oleh admin.',
                'data' => null
            ], 403);
        }

        $token = $user->createToken('vonic-api')->plainTextToken;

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
                'token' => $token
            ]
        ]);
    }

    // 4. Menampilkan profil (GET /api/profile)
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Profile berhasil diambil.',
            'data' => array_merge($user->toArray(), [
                'foto_url' => $user->foto
                    ? Storage::url($user->foto)
                    : null,
            ])
        ]);
    }

    // 5. Update profil + upload foto (POST /api/profile)
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'nama'    => 'sometimes|required|string|max:255',
            'no_telp' => 'nullable|string|max:20',
            'foto'    => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Email, pekerjaan, dan unit_kerja tidak dapat diubah oleh user
        $data = $request->only(['nama', 'no_telp']);

        $phoneChanged = $request->has('no_telp') && ($request->no_telp ?? null) !== ($user->no_telp ?? null);
        $phoneLock = null;
        if ($phoneChanged) {
            $phoneLock = \Illuminate\Support\Facades\Cache::lock('vonic_user_phone_sync_lock', 5);
            if (! $phoneLock->get()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: data nomor telepon sedang diunduh atau diperbarui oleh admin lain. Silakan coba simpan kembali.',
                    'data'    => null,
                ], 409);
            }
        }

        try {
            if ($request->boolean('remove_foto')) {
                if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                    Storage::disk('public')->delete($user->foto);
                }
                $user->foto = null;
            } elseif ($request->hasFile('foto')) {
                // Hapus foto lama jika ada
                if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                    Storage::disk('public')->delete($user->foto);
                }

                $path = $request->file('foto')->store('foto_profil', 'public');
                $data['foto'] = $path;
            }

            $user->fill(array_filter($data, fn($v) => !is_null($v)));
            $user->save();
        } finally {
            if ($phoneLock) {
                $phoneLock->release();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => array_merge($user->fresh()->toArray(), [
                'foto_url' => $user->foto
                    ? Storage::url($user->foto)
                    : null,
            ])
        ]);
    }

    // 6. Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => null
        ]);
    }
}
