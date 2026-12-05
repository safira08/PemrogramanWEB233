<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

/**
 * Class User
 *
 * Model Eloquent yang merepresentasikan tabel 'users' pada FlipPlay.
 * Mengimplementasikan JWTSubject agar pengguna dapat diautentikasi menggunakan JSON Web Token (JWT).
 *
 * Catatan Keamanan RBAC:
 * Kolom 'role' SENGAJA TIDAK dimasukkan ke dalam $fillable agar pengguna tidak dapat
 * memanipulasi role menjadi 'creator' melalui request registrasi (mass assignment protection).
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Casting atribut otomatis.
     * Cast 'hashed' membuat Laravel otomatis mengenkripsi password saat User::create() dipanggil.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Mengembalikan primary key pengguna yang disimpan di klaim 'sub' pada payload JWT.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Menambahkan klaim kustom ke payload JWT (menyertakan role pengguna).
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role ?? 'user',
        ];
    }

    /**
     * Relasi Many-to-Many ke Media (koleksi media pribadi milik pengguna).
     * Menggunakan tabel pivot konvensional 'media_user'.
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_user')
            ->withPivot(['id', 'notes'])
            ->withTimestamps();
    }

    /**
     * Relasi One-to-Many ke Media yang dipublikasikan oleh akun Creator di Creator Studio.
     */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'creator_id');
    }
}
