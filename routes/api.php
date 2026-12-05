<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorStudioController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserCollectionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FlipPlay REST API Routes (Lanjutan Modul 4 -> Modul 5)
|--------------------------------------------------------------------------
| Seluruh endpoint dapat diverifikasi melalui: `php artisan route:list`
|
| Pembagian Hak Akses Route (Middleware & RBAC):
| 1. PUBLIC ROUTE (tanpa token JWT):
|    - POST /api/auth/register
|    - POST /api/auth/login
|    - GET  /api/media
|    - GET  /api/media/{media}
|
| 2. PROTECTED ROUTE - AUTHENTICATED (middleware: auth:api | role user & creator):
|    - GET    /api/auth/me
|    - POST   /api/auth/logout
|    - GET    /api/users
|    - GET    /api/users/{user}
|    - GET    /api/users/{user}/collections
|    - POST   /api/users/{user}/collections
|    - DELETE /api/users/{user}/collections/{media}
|
| 3. PROTECTED ROUTE - CREATOR ONLY (middleware: auth:api + role:creator):
|    - CRUD Creator Studio : /api/creator-studio/media (index, store, show, update, destroy)
|    - Write Katalog Media : POST/PUT/PATCH/DELETE /api/media
|    * Role 'user' akan ditolak dengan HTTP 403 Forbidden.
|    * Tanpa token / token tidak valid / sudah logout ditolak dengan HTTP 401 Unauthorized.
*/

// =========================================================================
// 1. GROUP AUTHENTICATION (/api/auth/*)
// =========================================================================
Route::prefix('auth')->group(function (): void {
    // Public Auth Routes (belum punya token)
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');

    // Protected Auth Routes (wajib menyertakan Bearer Token JWT yang valid)
    Route::middleware('auth:api')->group(function (): void {
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
    });
});

// =========================================================================
// 2. PUBLIC CATALOG ROUTES (Katalog FlipPlay dapat dilihat semua orang)
// =========================================================================
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

// =========================================================================
// 3. PROTECTED ROUTES (Wajib Login dengan JWT -> middleware auth:api)
// =========================================================================
Route::middleware('auth:api')->group(function (): void {
    // 3a. Endpoint untuk semua pengguna yang sudah login (role: user & creator)
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // Custom Action Koleksi Pribadi Pengguna (Many-to-Many attach/detach)
    Route::get('users/{user}/collections', [UserCollectionController::class, 'index'])
        ->name('users.collections.index');
    Route::post('users/{user}/collections', [UserCollectionController::class, 'store'])
        ->name('users.collections.store');
    Route::delete('users/{user}/collections/{media}', [UserCollectionController::class, 'destroy'])
        ->name('users.collections.destroy');

    // 3b. Endpoint Khusus Role 'creator' (RBAC -> urutan wajib setelah auth:api)
    Route::middleware('role:creator')->group(function (): void {
        // CREATOR STUDIO: Area eksklusif pengelolaan konten FlipPlay + File Upload Thumbnail
        Route::prefix('creator-studio')->name('creator-studio.')->group(function (): void {
            Route::apiResource('media', CreatorStudioController::class)
                ->parameters(['media' => 'media']);
        });

        // Operasi write (store, update, destroy) pada endpoint /api/media juga khusus role creator
        Route::apiResource('media', MediaController::class)
            ->except(['index', 'show'])
            ->parameters(['media' => 'media']);
    });
});
