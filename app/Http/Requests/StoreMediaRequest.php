<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StoreMediaRequest
 *
 * Form Request untuk memvalidasi input saat menambahkan konten media baru FlipPlay
 * melalui Creator Studio (POST /api/creator-studio/media atau POST /api/media).
 *
 * Mencakup validasi data katalog FlipPlay dan validasi file upload thumbnail:
 * - nullable                   : Thumbnail bersifat opsional
 * - image                      : File wajib berupa gambar
 * - mimes:jpg,jpeg,png,webp    : Format gambar diperiksa dari isi file (MIME type), bukan sekadar ekstensi
 * - max:10240                  : Ukuran maksimal 10.240 KB (10 MB)
 */
class StoreMediaRequest extends FormRequest
{
    /**
     * Otorisasi dasar ditangani oleh middleware auth:api dan role:creator pada route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi data konten dan file upload thumbnail.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Judul media wajib diisi dan tidak boleh duplikat di katalog FlipPlay
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],

            // Jenis media resmi FlipPlay: anime, drama, manga, light novel
            'type' => ['required', 'string', 'in:anime,drama,manga,light novel'],

            // Genre media wajib diisi
            'genre' => ['required', 'string', 'max:100'],

            // Tahun rilis opsional (angka tahun)
            'release_year' => ['nullable', 'integer', 'min:1800', 'max:2100'],

            // Durasi/jumlah episode/chapter opsional
            'duration' => ['nullable', 'integer', 'min:1'],

            // Sinopsis atau deskripsi konten bersifat opsional
            'description' => ['nullable', 'string'],

            // Validasi file upload gambar/thumbnail konten (maksimal 10 MB, format jpg/jpeg/png/webp)
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * Pesan error validasi kustom dalam bahasa Indonesia (menghasilkan HTTP 422).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media ini sudah terdaftar di FlipPlay, silakan gunakan judul lain.',
            'type.required' => 'Jenis media wajib dipilih.',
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
