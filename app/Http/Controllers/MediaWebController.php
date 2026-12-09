<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\View\View;

/**
 * Class MediaWebController
 *
 * Controller khusus untuk merender halaman web Blade katalog FlipPlay (routes/web.php).
 * Sesuai materi Bab 5.2 Modul 5:
 * - Berjalan pada origin yang sama (tidak memerlukan CORS).
 * - Mengambil data dari Model Media lalu memformatnya dengan MediaResource yang sama seperti API,
 *   agar struktur data antara web Blade dan REST API tetap konsisten.
 */
class MediaWebController extends Controller
{
    /**
     * Menampilkan halaman daftar katalog media FlipPlay di browser (GET /media).
     */
    public function index(): View
    {
        $media = Media::with('creator')
            ->withCount('users')
            ->latest()
            ->get();

        // Memakai MediaResource yang sama seperti API agar struktur array & thumbnail_url 100% identik
        $mediaList = MediaResource::collection($media)->response()->getData(true)['data'] ?? [];

        return view('media.index', [
            'mediaList' => $mediaList,
        ]);
    }
}
