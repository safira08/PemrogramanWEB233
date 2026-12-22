<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class CheckRole
 *
 * Custom Middleware untuk Otorisasi Berbasis Role (RBAC - Role-Based Access Control).
 * Didaftarkan dengan alias 'role' di bootstrap/app.php.
 *
 * Cara pakai di routes/api.php:
 * - middleware('role:creator')      -> hanya role 'creator' yang diizinkan
 * - middleware('role:creator,user') -> salah satu dari role tersebut diizinkan
 *
 * Catatan urutan: Middleware ini WAJIB dipasang setelah 'auth:api' agar pengguna sudah dikenali lebih dulu.
 */
class CheckRole
{
    /**
     * Memeriksa apakah role pengguna yang sedang login termasuk dalam daftar role yang diizinkan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        // otorasi Jika pengguna belum terautentikasi, tolak dengan 401 Unauthorized
        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Jika role pengguna tidak sesuai dengan role yang diizinkan pada endpoint ini, tolak dengan 403 Forbidden
        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Akses ditolak (Forbidden). Fitur ini hanya dapat diakses oleh role: '.implode(', ', $roles).'.',
            ], 403);
        }

        // Lanjutkan request ke controller apabila role valid
        return $next($request);
    }
}
