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
 * Class MediaController
 *
 * Menangani katalog media publik FlipPlay dan operasi CRUD media:
 * - index & show : Public route (siapa saja dapat menjelajahi katalog FlipPlay tanpa login)
 * - store, update, destroy : Protected route khusus role 'creator' (mendukung upload thumbnail)
 */
class MediaController extends Controller
{
    /**
     * Menampilkan daftar seluruh katalog media FlipPlay (Public Route).
     * Mendukung pencarian/filter melalui query string (?search=..., ?title=..., ?type=..., ?genre=...).
     *
     * HTTP Status: 200 OK
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Eager load relasi creator agar tidak terjadi N+1 query
        $query = Media::with('creator');

        // Pencarian umum berdasarkan judul, genre, atau deskripsi
        if ($request->filled('search')) {
            $keyword = $request->query('search');
            $query->where(function ($q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('genre', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        // Filter spesifik berdasarkan judul
        if ($request->filled('title')) {
            $query->where('title', 'like', '%'.$request->query('title').'%');
        }

        // Filter berdasarkan jenis media resmi FlipPlay (anime, drama, manga, light novel)
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        // Filter berdasarkan genre
        if ($request->filled('genre')) {
            $query->where('genre', 'like', '%'.$request->query('genre').'%');
        }

        return MediaResource::collection($query->latest()->get());
    }

    /**
     * Menambahkan media baru ke katalog FlipPlay beserta upload thumbnail opsional (Khusus role creator).
     *
     * HTTP Status: 201 Created
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['thumbnail']);
        $data['creator_id'] = auth('api')->id();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);
        $media->load('creator');

        return (new MediaResource($media))
            ->additional(['message' => 'Media baru berhasil ditambahkan ke dalam katalog FlipPlay.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail satu media beserta info creator dan daftar pengguna yang mengoleksinya (Public Route).
     *
     * HTTP Status: 200 OK
     */
    public function show(Media $media): MediaResource
    {
        // Eager Loading relasi creator dan users
        $media->load(['creator', 'users']);

        return new MediaResource($media);
    }

    /**
     * Memperbarui data media beserta opsional mengganti file thumbnail (Khusus role creator).
     *
     * HTTP Status: 200 OK
     */
    public function update(UpdateMediaRequest $request, Media $media): JsonResponse
    {
        $data = Arr::except($request->validated(), ['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }

            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);
        $media->load('creator');

        return (new MediaResource($media))
            ->additional(['message' => "Data media '{$media->title}' berhasil diperbarui."])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Menghapus data media dari katalog FlipPlay beserta file thumbnail-nya (Khusus role creator).
     *
     * HTTP Status: 200 OK
     */
    public function destroy(Media $media): JsonResponse
    {
        $mediaTitle = $media->title;

        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->json([
            'message' => "Media '{$mediaTitle}' berhasil dihapus secara permanen dari sistem FlipPlay.",
        ], 200);
    }
}
