<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambahkan kolom 'role' pada tabel 'users'.
 * Digunakan untuk menerapkan Otorisasi Berbasis Role (RBAC) di FlipPlay:
 * - 'user'    : Pengguna biasa (nilai default saat registrasi, hanya bisa lihat katalog & kelola koleksi sendiri).
 * - 'creator' : Kreator konten FlipPlay (dibuat melalui seeder, berhak mengakses Creator Studio).
 */
return new class extends Migration
{
    /**
     * Menambahkan kolom role ke tabel users dengan nilai default 'user'.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Nilai default 'user' memastikan setiap akun baru dari endpoint register tidak otomatis jadi creator
            $table->string('role')->default('user')->after('password');
        });
    }

    /**
     * Membatalkan migrasi dengan menghapus kolom role.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }
};
