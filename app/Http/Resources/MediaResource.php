<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Class MediaResource
 *
 * API Resource untuk memformat data konten Media FlipPlay menjadi JSON yang konsisten.
 * Menyertakan path dan URL publik thumbnail (File Storage Modul 5), info creator,
 * serta relasi kondisional 'whenLoaded' dan 'whenPivotLoaded'.
 */
class MediaResource extends JsonResource
{
    /**
     * Mengubah resource Media menjadi array untuk respons JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'release_year' => $this->release_year,
            'duration' => $this->duration,
            'description' => $this->description,

            // Path relatif file di disk 'public' (contoh: thumbnails/abc123.jpg)
            'thumbnail_path' => $this->thumbnail_path,

            // URL publik yang bisa langsung dibuka di browser melalui symlink public/storage
            'thumbnail_url' => $this->thumbnail_path ? url('storage/'.$this->thumbnail_path) : null,

            // Informasi akun creator pembuat konten (muncul jika eager loaded dengan load/with('creator'))
            'creator' => new UserResource($this->whenLoaded('creator')),

            // Jumlah pengguna yang mengoleksi konten ini (muncul jika dihitung via withCount('users'))
            'collectors_count' => $this->whenCounted('users'),

            // Detail pivot koleksi pengguna (muncul saat diakses dari koleksi user)
            'collection_detail' => $this->whenPivotLoaded('media_user', function (): array {
                return [
                    'notes' => $this->pivot->notes,
                    'added_at' => $this->pivot->created_at?->toISOString(),
                ];
            }),

            // Daftar pengguna yang mengoleksi media ini (hanya muncul jika sudah eager loaded)
            'collected_by_users' => UserResource::collection($this->whenLoaded('users')),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
