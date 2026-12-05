<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Class Media
 *
 * Model Eloquent yang merepresentasikan tabel 'media' (konten katalog FlipPlay:
 * anime, drama, manga, dan light novel).
 */
class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    /**
     * Kolom yang diizinkan untuk mass assignment, termasuk creator_id dan thumbnail_path (Modul 5).
     */
    protected $fillable = [
        'creator_id',
        'title',
        'type',
        'genre',
        'release_year',
        'duration',
        'description',
        'thumbnail_path',
    ];

    /**
     * Casting otomatis tipe data kolom angka.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'creator_id' => 'integer',
            'release_year' => 'integer',
            'duration' => 'integer',
        ];
    }

    /**
     * Relasi Many-to-Many ke Pengguna (daftar user yang menyimpan media ini di koleksi mereka).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')
            ->withPivot(['id', 'notes'])
            ->withTimestamps();
    }

    /**
     * Relasi BelongsTo ke akun Creator yang mengelola/mempublikasikan konten ini di Creator Studio.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
