<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Class CreatorSeeder
 *
 * Seeder khusus untuk membuat akun dengan role 'creator' pada FlipPlay.
 * Sesuai ketentuan RBAC Modul 5:
 * - Role 'creator' tidak boleh ditentukan dari endpoint register publik.
 * - Akun creator hanya dibuat secara terkontrol melalui seeder ini.
 *
 * Dapat dijalankan terpisah dengan: `php artisan db:seed --class=CreatorSeeder`
 */
class CreatorSeeder extends Seeder
{
    /**
     * Menjalankan seeding akun Creator resmi FlipPlay.
     */
    public function run(): void
    {
        // Akun Creator Utama FlipPlay Studio
        $creator = User::firstOrNew([
            'email' => 'creator@flipplay.test',
        ]);
        $creator->name = 'FlipPlay Official Creator';
        $creator->password = 'password123'; // Otomatis di-hash oleh cast 'hashed' pada model User
        $creator->role = 'creator';         // Diisi eksplisit karena 'role' tidak ada di $fillable
        $creator->save();

        // Akun Creator Kedua (Partner Studio Anime & Manga)
        $studioPartner = User::firstOrNew([
            'email' => 'studio@flipplay.test',
        ]);
        $studioPartner->name = 'Sakura Anime Studio';
        $studioPartner->password = 'password123';
        $studioPartner->role = 'creator';
        $studioPartner->save();
    }
}
