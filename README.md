# FlipPlay REST API — Modul 4 & Modul 5 (Laravel)

Proyek ini adalah implementasi **REST API FlipPlay** menggunakan **Laravel** (lanjutan dari Demo Modul 4 ke **Demo Modul 5**).  
Tema katalog resmi FlipPlay mencakup 4 jenis media: **`anime`**, **`drama`**, **`manga`**, dan **`light novel`**.

---

## 📌 Fitur Utama (Modul 4 + Modul 5)

1. **Autentikasi JWT (`php-open-source-saver/jwt-auth`)**:
   - `POST /api/auth/register` — Registrasi akun baru (role otomatis default `'user'`, tidak bisa injeksi `'creator'`).
   - `POST /api/auth/login` — Login dan mendapatkan Bearer Token JWT.
   - `GET /api/auth/me` — Melihat profil pengguna yang sedang login.
   - `POST /api/auth/logout` — Mematikan (blacklist) token JWT sehingga tidak dapat dipakai ulang.
2. **Middleware & Proteksi Route (`auth:api`)**:
   - Pemisahan jelas antara **Public Route** dan **Protected Route** menggunakan route group.
   - Akses ke protected route tanpa token / token tidak valid / token setelah logout ditolak dengan **`401 Unauthorized`**.
3. **Otorisasi Berbasis Role / RBAC (`CheckRole` -> `role:creator`)**:
   - Dua role utama: **`user`** (default) dan **`creator`** (dibuat khusus via `CreatorSeeder`).
   - Akses role `user` ke fitur khusus `creator` ditolak dengan **`403 Forbidden`**.
4. **Creator Studio (`/api/creator-studio/media`)**:
   - Area pengelolaan konten (CRUD lengkap `index`, `show`, `store`, `update`, `destroy`) eksklusif untuk role **`creator`**.
5. **File Storage & Upload Thumbnail**:
   - Upload gambar `thumbnail` konten (validasi `image`, `mimes:jpg,jpeg,png,webp`, `max:10240` / 10 MB).
   - Disimpan pada disk **`public`** (`storage/app/public/thumbnails/...`) dan dapat dibuka melalui URL publik (`thumbnail_url`) berkat `php artisan storage:link`.
6. **Eloquent Many-to-Many & Custom Action (Modul 4)**:
   - Koleksi pribadi pengguna (`media_user` pivot table) menggunakan `attach()` (cegah duplikat `409 Conflict`) dan `detach()`.
7. **CORS Configuration**:
   - Konfigurasi CORS telah dipublish pada `config/cors.php`.

---

## 👤 Akun Default Hasil Seeder

| Role | Nama | Email | Password |
| :---: | :--- | :--- | :--- |
| **`creator`** | FlipPlay Official Creator | `creator@flipplay.test` | `password123` |
| **`creator`** | Sakura Anime Studio | `studio@flipplay.test` | `password123` |
| **`user`** | Ahmad Fauzi | `ahmad@flipplay.test` | `password123` |
| **`user`** | Siti Nurhaliza | `siti@flipplay.test` | `password123` |

---

## 🔐 Tabel Hak Akses Endpoint (RBAC)

| Endpoint | Publik (Tanpa Login) | Role `user` | Role `creator` |
| :--- | :---: | :---: | :---: |
| `POST /api/auth/register`, `POST /api/auth/login` | ✅ | ✅ | ✅ |
| `GET /api/media`, `GET /api/media/{media}` | ✅ | ✅ | ✅ |
| `GET /api/auth/me`, `POST /api/auth/logout` | ❌ (401) | ✅ | ✅ |
| `GET/POST/DELETE /api/users/{user}/collections` | ❌ (401) | ✅ | ✅ |
| `GET/POST/PUT/PATCH/DELETE /api/creator-studio/media` | ❌ (401) | ❌ (403) | ✅ |
| `POST/PUT/PATCH/DELETE /api/media` | ❌ (401) | ❌ (403) | ✅ |

---

## 🚀 Panduan Menjalankan Project

1. Nyalakan **Laragon** (`Start All`) agar MySQL aktif.
2. Jalankan migrasi & seeder bersih:
   ```powershell
   php artisan migrate:fresh --seed
   ```
3. Pastikan storage symlink aktif:
   ```powershell
   php artisan storage:link
   ```
4. Jalankan server Laravel:
   ```powershell
   php artisan serve
   ```

---

## 🧪 Pengujian Postman & Automated Test

- **Postman Collection Modul 5:** Import file `FlipPlay_API_Modul5_Postman_Collection.json` ke Postman.  
  *(Token JWT otomatis tersimpan saat Anda klik Send pada request Login User dan Login Creator).*
- **PHPUnit Automated Test:**
  ```powershell
  php artisan test --testdox
  ```
