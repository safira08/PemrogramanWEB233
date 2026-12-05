<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class UpdateMediaRequest
 *
 * Form Request untuk memvalidasi pembaruan konten media FlipPlay (PUT/PATCH).
 * Menggunakan rule 'sometimes' agar mendukung pembaruan sebagian data (PATCH)
 * serta mendukung penggantian file gambar thumbnail.
 */
class UpdateMediaRequest extends FormRequest
{
    /**
     * Otorisasi ditangani oleh middleware auth:api dan role:creator.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pembaruan data konten dan thumbnail.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Ambil ID media dari parameter route untuk pengecualian rule unique
        $media = $this->route('media');
        $mediaId = is_object($media) ? $media->id : $media;

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($mediaId),
            ],
            'type' => ['sometimes', 'required', 'string', 'in:anime,drama,manga,light novel'],
            'genre' => ['sometimes', 'required', 'string', 'max:100'],
            'release_year' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'duration' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],

            // Validasi file upload thumbnail saat update (opsional, maksimal 10 MB)
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * Pesan error validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media ini sudah terdaftar di sistem FlipPlay.',
            'type.in' => 'Jenis media harus salah satu dari: anime, drama, manga, light novel.',
            'genre.required' => 'Genre media wajib diisi.',
            'release_year.integer' => 'Tahun rilis harus berupa angka tahun.',
            'duration.integer' => 'Durasi harus berupa angka bulat.',
            'thumbnail.image' => 'File thumbnail harus berupa gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail hanya boleh bertipe: jpg, jpeg, png, atau webp.',
            'thumbnail.max' => 'Ukuran file thumbnail maksimal adalah 10 MB (10240 KB).',
        ];
    }
}
