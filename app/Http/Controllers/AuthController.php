<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Class AuthController
 *
 * Menangani seluruh proses autentikasi berbasis JSON Web Token (JWT) pada FlipPlay:
 * - register : Mendaftarkan akun baru dengan role default 'user' (Public)
 * - login    : Memverifikasi email & password lalu mengembalikan token JWT (Public)
 * - me       : Menampilkan profil pengguna yang sedang login berdasarkan Bearer token (Protected)
 * - logout   : Mematikan (blacklist/invalidate) token JWT agar tidak bisa dipakai lagi (Protected)
 */
class AuthController extends Controller
{
    /**
     * Mendaftarkan akun pengguna FlipPlay baru (Public Route).
     * Role otomatis diisi default 'user' oleh database (tidak membaca role dari request).
     *
     * HTTP Status: 201 Created
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Password tidak perlu Hash::make() manual karena model User sudah punya cast 'hashed'
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
        ]);

        // Refresh model agar nilai default kolom 'role' ('user') dari database ikut terbaca
        $user->refresh();

        return response()->json([
            'message' => 'Registrasi akun FlipPlay berhasil.',
            'user' => new UserResource($user),
        ], 201);
    }

    
    public function login(LoginRequest $request): JsonResponse
    {
        //Autentikasi
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Email atau password tidak valid.',
            ], 401);
        }

        /** @var User $user */
        $user = auth('api')->user();

        return response()->json([
            'message' => 'Login ke FlipPlay berhasil.',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ], 200);
    }


    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $user->load('media');

        return response()->json([
            'message' => 'Profil pengguna FlipPlay berhasil dimuat.',
            'user' => new UserResource($user),
        ], 200);
    }


    public function logout(): JsonResponse
    {
        // Mematikan / invalidate token JWT yang sedang aktif
        auth('api')->logout();

        return response()->json([
            'message' => 'Berhasil logout dari FlipPlay. Token JWT telah dinonaktifkan.',
        ], 200);
    }
}
