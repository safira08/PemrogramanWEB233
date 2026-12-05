<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menambahkan kolom 'creator_id' dan 'thumbnail_path' pada tabel 'media'.
 * - creator_id     : Mencatat pengguna ber-role creator yang mempublikasikan konten di Creator Studio.
 * - thumbnail_path : Menyimpan path relatif file gambar/thumbnail konten di disk 'public' (storage/app/public/thumbnails/...).
 */
return new class extends Migration
{
    /**
     * Menambahkan kolom creator_id dan thumbnail_path ke tabel media.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            // Relasi ke akun creator pembuat konten (nullable agar kompatibel dengan data sebelumnya)
            $table->foreignId('creator_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();

            // Menyimpan path file gambar thumbnail di storage public (bukan isi biner gambarnya)
            $table->string('thumbnail_path')->nullable()->after('description');
        });
    }

    /**
     * Membatalkan migrasi dengan menghapus foreign key dan kedua kolom tambahan.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn('thumbnail_path');
        });
    }
};
