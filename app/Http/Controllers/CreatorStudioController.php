<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Class CreatorStudioController
 *
 * Controller khusus untuk fitur Creator Studio pada FlipPlay (Modul 5).
 * Seluruh endpoint di controller ini WAJIB melewati middleware:
 * 1. 'auth:api'     -> Memastikan pengguna sudah login dengan token JWT yang valid (401 jika tidak).
 * 2. 'role:creator' -> Memastikan hanya role 'creator' yang bisa mengakses (403 jika role 'user').
 *
 * Menyediakan operasi CRUD lengkap untuk pengelolaan konten FlipPlay beserta
 * fitur upload, penggantian, dan penghapusan gambar thumbnail pada disk 'public'.
 */
class CreatorStudioController extends Controller
{
    /**
     * Menampilkan daftar konten FlipPlay di dashboard Creator Studio.
     * Mendukung query filter ?title=..., ?type=..., dan ?mine=1 (hanya konten milik creator login).
     *
     * HTTP Status: 200 OK
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Eager load relasi creator dan hitung jumlah kolektor (users_count)
        $query = Media::with('creator')->withCount('users');

        // Filter opsional: tampilkan hanya konten yang dibuat oleh creator yang sedang login
        if ($request->boolean('mine')) {
            $query->where('creator_id', auth('api')->id());
        }

        // Filter pencarian judul
        if ($request->filled('title')) {
            $query->where('title', 'like', '%'.$request->query('title').'%');
        }

        // Filter jenis media FlipPlay (anime, drama, manga, light novel)
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        return MediaResource::collection($query->latest()->get());
    }

    /**
     * Menambahkan konten baru di Creator Studio beserta upload gambar thumbnail (opsional).
     * File thumbnail disimpan ke disk 'public' di folder storage/app/public/thumbnails.
     *
     * HTTP Status: 201 Created
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['thumbnail']);

        // Otomatis menetapkan akun creator yang sedang login sebagai pemilik/pembuat konten
        $data['creator_id'] = auth('api')->id();

        // Jika ada file gambar thumbnail yang diunggah, simpan ke disk 'public'
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);
        $media->load('creator');

        return (new MediaResource($media))
            ->additional(['message' => 'Konten baru berhasil dipublikasikan melalui Creator Studio FlipPlay.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail satu konten di Creator Studio beserta data creator dan daftar kolektornya.
     *
     * HTTP Status: 200 OK
     */
    public function show(Media $media): MediaResource
    {
        $media->load(['creator', 'users']);
        $media->loadCount('users');

        return new MediaResource($media);
    }

    /**
     * Memperbarui konten di Creator Studio (termasuk opsional mengganti gambar thumbnail).
     * Jika thumbnail baru diunggah, file thumbnail lama pada disk 'public' otomatis dihapus.
     *
     * HTTP Status: 200 OK
     */
    public function update(UpdateMediaRequest $request, Media $media): JsonResponse
    {
        $data = Arr::except($request->validated(), ['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            // Hapus file thumbnail lama dari storage public agar tidak meninggalkan file yatim
            if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }

            // Simpan file thumbnail baru ke disk 'public'
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);
        $media->load('creator');

        return (new MediaResource($media))
            ->additional(['message' => "Konten '{$media->title}' berhasil diperbarui di Creator Studio."])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Menghapus konten dari Creator Studio sekaligus membersihkan file thumbnail-nya di storage public.
     *
     * HTTP Status: 200 OK
     */
    public function destroy(Media $media): JsonResponse
    {
        $mediaTitle = $media->title;

        // Bersihkan file thumbnail di storage/app/public jika ada
        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'message' => "Konten '{$mediaTitle}' berhasil dihapus dari Creator Studio FlipPlay.",
        ], 200);
    }
}
