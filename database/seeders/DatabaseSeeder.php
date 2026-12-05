<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Class DatabaseSeeder
 *
 * Seeder utama FlipPlay untuk mengisi data awal yang sesuai tema FlipPlay:
 * 1. Akun Creator resmi (via CreatorSeeder) untuk mengakses Creator Studio.
 * 2. Akun Pengguna biasa (role default 'user') untuk mengoleksi media.
 * 3. Katalog 4 jenis media resmi FlipPlay: anime, drama, manga, light novel.
 * 4. Relasi pivot 'media_user' (koleksi media milik pengguna).
 *
 * Jalankan dengan: `php artisan migrate:fresh --seed`
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan proses seeding database FlipPlay.
     */
    public function run(): void
    {
        // 1. Jalankan CreatorSeeder untuk membuat akun role 'creator'
        $this->call(CreatorSeeder::class);

        $officialCreator = User::where('email', 'creator@flipplay.test')->firstOrFail();
        $studioPartner = User::where('email', 'studio@flipplay.test')->firstOrFail();

        // 2. Buat Contoh Akun Pengguna Biasa (role otomatis default = 'user')
        $user1 = User::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@flipplay.test',
            'password' => 'password123',
        ]);

        $user2 = User::create([
            'name' => 'Siti Nurhaliza',
            'email' => 'siti@flipplay.test',
            'password' => 'password123',
        ]);

        // 3. Buat Contoh Katalog Media Resmi FlipPlay (Anime, Drama, Manga, Light Novel)
        $media1 = Media::create([
            'creator_id' => $officialCreator->id,
            'title' => 'Attack on Titan',
            'type' => 'anime',
            'genre' => 'Action / Dark Fantasy',
            'release_year' => 2013,
            'duration' => 24,
            'description' => 'Umat manusia berjuang bertahan hidup di balik tembok raksasa dari ancaman Titan pemakan manusia.',
        ]);

        $media2 = Media::create([
            'creator_id' => $officialCreator->id,
            'title' => 'Moving',
            'type' => 'drama',
            'genre' => 'Sci-Fi / Action',
            'release_year' => 2023,
            'duration' => 50,
            'description' => 'Kisah anak-anak SMA dengan kekuatan super warisan orang tua mereka yang mantan agen rahasia.',
        ]);

        $media3 = Media::create([
            'creator_id' => $studioPartner->id,
            'title' => 'One Piece',
            'type' => 'manga',
            'genre' => 'Adventure / Fantasy',
            'release_year' => 1997,
            'duration' => 1100,
            'description' => 'Petualangan Monkey D. Luffy dan bajak laut Topi Jerami mengarungi Grand Line mencari harta karun One Piece.',
        ]);

        $media4 = Media::create([
            'creator_id' => $studioPartner->id,
            'title' => 'Solo Leveling',
            'type' => 'light novel',
            'genre' => 'Action / Fantasy',
            'release_year' => 2016,
            'duration' => 270,
            'description' => 'Perjalanan Sung Jin-Woo dari hunter terlemah menjadi hunter terkuat di dunia melalui sistem quest misterius.',
        ]);

        // 4. Hubungkan data relasi Many-to-Many ke tabel pivot 'media_user' (Koleksi Pengguna)
        // Ahmad Fauzi (user biasa) mengoleksi Attack on Titan dan One Piece
        $user1->media()->attach($media1->id, [
            'notes' => 'Anime favorit dengan plot twist terbaik',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user1->media()->attach($media3->id, [
            'notes' => 'Manga legendaris wajib dibaca',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Siti Nurhaliza (user biasa) mengoleksi Moving dan Solo Leveling
        $user2->media()->attach($media2->id, [
            'notes' => 'Drama korea action terbaik tahun 2023',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user2->media()->attach($media4->id, [
            'notes' => 'Light novel seru pas maraton akhir pekan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
