<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Class FlipPlayApiTest
 *
 * Pengujian otomatis lengkap untuk FlipPlay REST API (Lanjutan Modul 4 + Modul 5):
 * 1. Autentikasi JWT (register, login, me, logout & blacklist token)
 * 2. Pemisahan Public Route dan Protected Route (middleware auth:api -> 401)
 * 3. Otorisasi Berbasis Role / RBAC (user vs creator -> middleware role:creator -> 403)
 * 4. Creator Studio (CRUD konten FlipPlay khusus role creator)
 * 5. File Upload Thumbnail (validasi tipe/ukuran, simpan ke disk public, URL publik, hapus file lama)
 * 6. Koleksi Pengguna Many-to-Many (attach 201, duplikat 409, detach 200)
 */
class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Helper untuk login dan mendapatkan Bearer Token JWT.
     */
    private function loginAndGetToken(string $email, string $password = 'password123'): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $response->assertStatus(200);

        return (string) $response->json('token');
    }

    // =========================================================================
    // 1. AUTENTIKASI JWT (MODUL 5)
    // =========================================================================

    public function test_user_can_register_and_always_gets_default_role_user(): void
    {
        // Simulasi percobaan menyisipkan "role": "creator" saat register (harus diabaikan demi keamanan RBAC)
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rina Kartika',
            'email' => 'rina@flipplay.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'rina@flipplay.test')
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'rina@flipplay.test',
            'role' => 'user',
        ]);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Duplikat User',
            'email' => 'ahmad@flipplay.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_and_receive_jwt_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'ahmad@flipplay.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role'],
                'token',
                'token_type',
                'expires_in',
            ])
            ->assertJsonPath('user.role', 'user');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'ahmad@flipplay.test',
            'password' => 'password-salah',
        ]);

        $response->assertStatus(401);
    }

    public function test_me_endpoint_requires_valid_token_and_returns_authenticated_user(): void
    {
        // Tanpa token harus ditolak 401
        $this->getJson('/api/auth/me')->assertStatus(401);

        // Dengan token JWT valid harus berhasil 200
        $token = $this->loginAndGetToken('ahmad@flipplay.test');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'ahmad@flipplay.test');
    }

    public function test_logged_out_token_cannot_be_reused(): void
    {
        $token = $this->loginAndGetToken('ahmad@flipplay.test');

        // Logout mematikan token JWT
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200);

        // Reset guard instance agar token benar-benar diverifikasi ulang terhadap blacklist
        auth('api')->forgetUser();

        // Menggunakan token yang sudah di-logout harus ditolak dengan 401 Unauthorized
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    // =========================================================================
    // 2. PUBLIC ROUTE VS PROTECTED ROUTE & KOLEKSI PENGGUNA
    // =========================================================================

    public function test_public_catalog_routes_are_accessible_without_token(): void
    {
        // GET /api/media (public)
        $this->getJson('/api/media')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Attack on Titan']);

        // GET /api/media?title=Attack (public query filter)
        $this->getJson('/api/media?title=Attack')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Attack on Titan']);

        // GET /api/media/{id} (public detail + relasi users)
        $aot = Media::where('title', 'Attack on Titan')->firstOrFail();
        $this->getJson("/api/media/{$aot->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Attack on Titan')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'thumbnail_path',
                    'thumbnail_url',
                    'collected_by_users' => [
                        '*' => ['id', 'name', 'email', 'role'],
                    ],
                ],
            ]);
    }

    public function test_protected_collection_routes_reject_unauthenticated_request(): void
    {
        $user = User::where('email', 'ahmad@flipplay.test')->firstOrFail();

        $this->getJson("/api/users/{$user->id}/collections")->assertStatus(401);
        $this->postJson("/api/users/{$user->id}/collections", ['media_id' => 2])->assertStatus(401);
    }

    public function test_authenticated_user_can_manage_personal_media_collection(): void
    {
        $token = $this->loginAndGetToken('ahmad@flipplay.test');
        $user = User::where('email', 'ahmad@flipplay.test')->firstOrFail();
        $moving = Media::where('title', 'Moving')->firstOrFail();
        $aot = Media::where('title', 'Attack on Titan')->firstOrFail();
        $onePiece = Media::where('title', 'One Piece')->firstOrFail();

        // Lihat koleksi
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/users/{$user->id}/collections")
            ->assertStatus(200)
            ->assertJsonStructure(['user', 'collections']);

        // Tambah media baru ke koleksi (attach -> 201)
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/users/{$user->id}/collections", [
                'media_id' => $moving->id,
                'notes' => 'Mau ditonton akhir pekan',
            ])
            ->assertStatus(201);

        // Tambah media yang sama dua kali -> ditolak 409 Conflict
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/users/{$user->id}/collections", [
                'media_id' => $aot->id,
            ])
            ->assertStatus(409)
            ->assertJsonFragment(['message' => 'Media sudah ada di koleksi']);

        // Hapus media dari koleksi (detach -> 200)
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/users/{$user->id}/collections/{$onePiece->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('media_user', [
            'user_id' => $user->id,
            'media_id' => $onePiece->id,
        ]);
    }

    // =========================================================================
    // 3. OTORISASI BERBASIS ROLE (RBAC) & CREATOR STUDIO
    // =========================================================================

    public function test_unauthenticated_request_to_creator_studio_is_rejected_with_401(): void
    {
        $this->getJson('/api/creator-studio/media')->assertStatus(401);
        $this->postJson('/api/creator-studio/media', [])->assertStatus(401);
    }

    public function test_regular_user_is_forbidden_from_accessing_creator_studio(): void
    {
        $userToken = $this->loginAndGetToken('ahmad@flipplay.test');
        $media = Media::firstOrFail();

        // Role 'user' harus ditolak dengan 403 Forbidden di seluruh endpoint Creator Studio
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->getJson('/api/creator-studio/media')
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->postJson('/api/creator-studio/media', [
                'title' => 'Frieren: Beyond Journey End',
                'type' => 'anime',
                'genre' => 'Adventure / Fantasy',
            ])
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->patchJson("/api/creator-studio/media/{$media->id}", ['title' => 'Hack Judul'])
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->deleteJson("/api/creator-studio/media/{$media->id}")
            ->assertStatus(403);

        // Role 'user' juga ditolak menulis ke endpoint /api/media
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->postJson('/api/media', [
                'title' => 'Unauthorized Anime',
                'type' => 'anime',
                'genre' => 'Action',
            ])
            ->assertStatus(403);
    }

    // =========================================================================
    // 4. CREATOR STUDIO CRUD & FILE UPLOAD THUMBNAIL
    // =========================================================================

    public function test_creator_can_create_content_with_thumbnail_upload_on_public_disk(): void
    {
        Storage::fake('public');

        $creatorToken = $this->loginAndGetToken('creator@flipplay.test');
        $thumbnail = UploadedFile::fake()->image('jujutsu-kaisen.jpg', 800, 1200);

        $response = $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => 'Jujutsu Kaisen',
                'type' => 'anime',
                'genre' => 'Action / Supernatural',
                'release_year' => 2020,
                'duration' => 24,
                'description' => 'Yuji Itadori bergabung dengan sekolah penyihir Jujutsu untuk memusnahkan kutukan berbahaya.',
                'thumbnail' => $thumbnail,
            ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Jujutsu Kaisen')
            ->assertJsonPath('data.creator.email', 'creator@flipplay.test');

        $thumbnailPath = (string) $response->json('data.thumbnail_path');
        $thumbnailUrl = (string) $response->json('data.thumbnail_url');

        $this->assertNotEmpty($thumbnailPath);
        $this->assertStringContainsString('/storage/'.$thumbnailPath, $thumbnailUrl);
        Storage::disk('public')->assertExists($thumbnailPath);
    }

    public function test_creator_upload_rejects_invalid_file_type_and_empty_title(): void
    {
        Storage::fake('public');

        $creatorToken = $this->loginAndGetToken('creator@flipplay.test');
        $invalidFile = UploadedFile::fake()->create('script.pdf', 100, 'application/pdf');

        $response = $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => '',
                'type' => 'anime',
                'genre' => 'Action',
                'thumbnail' => $invalidFile,
            ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'thumbnail']);
    }

    public function test_creator_can_list_show_update_with_new_thumbnail_and_delete_content(): void
    {
        Storage::fake('public');

        $creatorToken = $this->loginAndGetToken('creator@flipplay.test');

        // 1. List konten di Creator Studio
        $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->getJson('/api/creator-studio/media')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Attack on Titan']);

        // 2. Buat konten dengan thumbnail awal
        $oldThumb = UploadedFile::fake()->image('demon-slayer-v1.png', 600, 900);
        $createRes = $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->post('/api/creator-studio/media', [
                'title' => 'Demon Slayer: Kimetsu no Yaiba',
                'type' => 'anime',
                'genre' => 'Action / Fantasy',
                'release_year' => 2019,
                'duration' => 24,
                'thumbnail' => $oldThumb,
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $mediaId = $createRes->json('data.id');
        $oldPath = (string) $createRes->json('data.thumbnail_path');
        Storage::disk('public')->assertExists($oldPath);

        // 3. Detail konten di Creator Studio
        $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->getJson("/api/creator-studio/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Demon Slayer: Kimetsu no Yaiba');

        // 4. Update konten + ganti thumbnail baru (file lama harus terhapus)
        $newThumb = UploadedFile::fake()->image('demon-slayer-v2.webp', 600, 900);
        $updateRes = $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->post("/api/creator-studio/media/{$mediaId}", [
                '_method' => 'PATCH',
                'title' => 'Demon Slayer: Infinity Castle',
                'thumbnail' => $newThumb,
            ], ['Accept' => 'application/json'])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Demon Slayer: Infinity Castle');

        $newPath = (string) $updateRes->json('data.thumbnail_path');
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);

        // 5. Delete konten (file thumbnail di disk public ikut terhapus)
        $this->withHeader('Authorization', 'Bearer '.$creatorToken)
            ->deleteJson("/api/creator-studio/media/{$mediaId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
        Storage::disk('public')->assertMissing($newPath);
    }

    // =========================================================================
    // 5. HALAMAN WEB BLADE KATALOG FLIPPLAY (BAB 5.2 MODUL 5)
    // =========================================================================

    public function test_web_blade_media_catalog_page_renders_successfully(): void
    {
        $this->get('/media')
            ->assertStatus(200)
            ->assertSee('Daftar Katalog Media FlipPlay')
            ->assertSee('Attack on Titan')
            ->assertSee('FlipPlay Official Creator');
    }
}
