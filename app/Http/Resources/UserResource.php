<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Class UserResource
 *
 * API Resource untuk memformat data akun pengguna FlipPlay menjadi JSON yang konsisten.
 * Menyertakan 'role' (user / creator) serta relasi kondisional 'whenLoaded' & 'whenPivotLoaded'.
 */
class UserResource extends JsonResource
{
    /**
     * Mengubah resource User menjadi array untuk respons JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role ?? 'user',

            // Detail pivot jika user dimuat melalui relasi Many-to-Many dari Media
            'collection_detail' => $this->whenPivotLoaded('media_user', function (): array {
                return [
                    'notes' => $this->pivot->notes,
                    'added_at' => $this->pivot->created_at?->toISOString(),
                ];
            }),

            // Daftar koleksi media milik pengguna (hanya muncul jika sudah eager loaded)
            'media_collection' => MediaResource::collection($this->whenLoaded('media')),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
