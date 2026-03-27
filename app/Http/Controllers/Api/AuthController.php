<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Menangani proses login API dan menerbitkan Token Sanctum
     */
    public function login(Request $request)
    {
        // 1. Validasi input
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 2. Coba autentikasi menggunakan Auth bawaan Laravel
        // Ini akan mengecek email dan password ke tabel users persis seperti login di web
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Email atau Password salah.',
            ], 401); // 401 artinya Unauthorized
        }

        // 3. Jika berhasil, ambil data user yang sedang mencoba login
        $user = User::where('email', $request->email)->firstOrFail();

        // 4. Buat Token Sanctum untuk user ini
        // 'auth_token' adalah nama tokennya, bebas dinamakan apa saja
        $token = $user->createToken('auth_token')->plainTextToken;

        // 5. Kembalikan response sukses beserta token-nya
        return response()->json([
            'message' => 'Login Berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer', // Standar tipe token
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                // Kamu bisa menambahkan data lain seperti role atau location di sini jika perlu
            ]
        ], 200);
    }

    /**
     * Menangani proses logout API dengan menghapus token
     */
    public function logout(Request $request)
    {
        // Hapus (revoke) token yang saat ini digunakan untuk request ini
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil. Token telah dihapus.'
        ], 200);
    }
}
