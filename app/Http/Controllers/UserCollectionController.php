<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddMediaToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserCollectionController extends Controller
{

    public function index(User $user): JsonResponse
    {
        // Eager load relasi media milik user
        $user->load('media');

        return response()->json([
            'message' => "Koleksi media milik pengguna '{$user->name}' berhasil dimuat.",
            'user' => new UserResource($user),
            'collections' => MediaResource::collection($user->media),
        ], 200);
    }


    public function store(AddMediaToCollectionRequest $request, User $user): JsonResponse
    {
        $mediaId = $request->validated('media_id');
        $notes = $request->validated('notes');

        // Menambah ke Koleksi (attach)
        return DB::transaction(function () use ($user, $mediaId, $notes) {
            $media = Media::findOrFail($mediaId);


            if ($user->media()->where('media_id', $mediaId)->exists()) {
                return response()->json([
                    'message' => 'Media sudah ada di koleksi',
                    'media_title' => $media->title,
                    'errors' => [
                        'media_id' => ["Media '{$media->title}' sudah ada di dalam koleksi Anda."]
                    ]
                ], 409);
            }

            $user->media()->attach($mediaId, [
                'notes' => $notes,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Berikan respons sukses dengan HTTP Status 201 Created
            return response()->json([
                'message' => "Media '{$media->title}' berhasil ditambahkan ke dalam koleksi {$user->name}.",
                'data' => [
                    'user_id' => $user->id,
                    'media' => new MediaResource($media),
                    'notes' => $notes,
                ]
            ], 201);
        });
    }


    public function destroy(User $user, Media $media): JsonResponse
    {
        // Menghapus dari Koleksi (detach)
        if (! $user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => "Gagal: Media '{$media->title}' tidak ditemukan di dalam koleksi {$user->name}.",
            ], 404);
        }
        $user->media()->detach($media->id);
        return response()->json([
            'message' => "Media '{$media->title}' berhasil dihapus dari koleksi {$user->name}.",
        ], 200);
    }
}
