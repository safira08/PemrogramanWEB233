# FlipPlay — Full-Stack Web Application (Modul 1–6 & Persiapan UAP)

**FlipPlay** adalah aplikasi web hiburan digital terpadu (**Anime**, **Drama**, **Manga**, dan **Light Novel**) yang dikembangkan secara bertahap dari **Modul 1 sampai Modul 6**. Proyek ini menggabungkan tampilan antarmuka **HTML5 semantik + Tailwind CSS v4 + Vanilla JavaScript ("The Vibe Grid")** dengan **REST API Laravel** (PHP OOP, CRUD, Eloquent Many-to-Many, Autentikasi JWT, Middleware RBAC, Creator Studio, File Upload, dan CORS).

---

## Teknologi yang Digunakan

- **Frontend (Modul 1, 2 & 6):** HTML5 Semantik, Tailwind CSS v4 (CDN), CSS Kustom, Vanilla JavaScript ES6+ (`fetch` API terpusat `apiFetch`, `FormData`, `localStorage`, DOM Manipulation, Event Handling)
- **Backend (Modul 3, 4 & 5):** PHP 8.5 (OOP), Laravel, MySQL (Laragon), Eloquent ORM
- **Autentikasi & Keamanan:** JSON Web Token (`php-open-source-saver/jwt-auth`), Custom Middleware RBAC (`CheckRole`), CORS (`config/cors.php`), Konfigurasi sensitif terpisah di `.env`
- **File Storage:** Laravel Public Disk (`storage/app/public/thumbnails`) & Symbolic Link (`public/storage`)
- **Pengujian:** Postman Collection (`FlipPlay_API_Modul5_Postman_Collection.json`) & PHPUnit Feature Tests

---

## Daftar Fitur yang Telah Diimplementasikan & Cara Penggunaannya

### 1. Landing Page Semantik, Responsif & Contact Form (Modul 1)
- **Fitur:** Struktur HTML5 semantik (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`), styling responsif dengan **Tailwind CSS v4** (desktop, tablet, mobile), tombol toggle menu mobile, hero section FlipPlay, kartu kategori hiburan (*Anime, Drama, Manga, Light Novel*), *Contact Form* dengan validasi input, dan *Footer*.
- **Cara Penggunaan:**
  1. Buka `http://127.0.0.1:5500/index.html` sebelum login untuk melihat Landing Page FlipPlay.
  2. Klik **Login** atau **Register** untuk masuk ke aplikasi, atau gulir ke bawah untuk melihat kategori hiburan dan mengirim pesan melalui **Hubungi Tim FlipPlay** (*Contact Form*).
  3. Pada layar kecil (mobile), klik tombol **Menu ☰** di navbar untuk membuka/menutup navigasi.

### 2. Autentikasi JWT — Register, Login, Profil (`/me`) & Logout (Modul 5 & 6)
- **Fitur:** Registrasi akun baru (otomatis mendapat role default `user`), login mengembalikan token JWT yang disimpan di `localStorage`, pengecekan profil aktif (`GET /api/auth/me`), serta logout yang memasukkan token ke blacklist JWT (`POST /api/auth/logout`).
- **Cara Penggunaan:**
  1. Buka halaman **Register** (`register.html`) untuk mendaftar akun baru, atau halaman **Login** (`login.html`) untuk masuk menggunakan akun demo seeder.
  2. Setelah login, nama & badge role tampil di navbar. Klik **Profil (/me)** untuk verifikasi token ke backend, atau **Logout** untuk menonaktifkan token dan kembali ke halaman login.

### 3. The Vibe Grid — Katalog Media, Unified Search & Aura-Based Discovery (Modul 2, 4 & 6)
- **Fitur:** Mengambil daftar konten dari API `GET /api/media` dengan *loading state* & *error handling*, **Unified Search real-time** saat mengetik (event `input`), filter jenis media (`anime`, `drama`, `manga`, `light novel`), dan tombol **Aura-Based Discovery** (*Semua Aura*, *High Energy*, *Melancholy*, *Binge Mode*) menggunakan array method `.filter()` dan template literal `.map().join('')`.
- **Cara Penggunaan:**
  1. Setelah login, halaman utama menampilkan katalog **The Vibe Grid**.
  2. Ketik judul atau genre di kolom pencarian untuk menyaring kartu secara real-time, pilih dropdown jenis media, atau klik salah satu tombol **Aura Discovery** (*High Energy*, *Melancholy*, *Binge Mode*).
  3. Klik **Reset** untuk menampilkan kembali seluruh katalog.

### 4. Koleksi Pribadi Pengguna — Relasi Many-to-Many (Modul 4 & 6)
- **Fitur:** Menambahkan konten ke koleksi pribadi (`POST /api/users/{user}/collections`) dengan proteksi anti-duplikat (`409 Conflict`) dan menghapus konten dari koleksi (`DELETE /api/users/{user}/collections/{media}`).
- **Cara Penggunaan:**
  1. Klik tombol **+ Koleksi** pada kartu konten di katalog untuk menyimpannya ke bagian **Koleksi Pribadi Saya**.
  2. Klik **Hapus dari Koleksi** pada kartu di bagian koleksi pribadi untuk menghapusnya.

### 5. Otorisasi RBAC, Route Guard & Creator Studio + File Upload (Modul 5 & 6)
- **Fitur:** Pemisahan hak akses antara role `user` dan `creator` (backend middleware `auth:api` + `role:creator` & frontend route guard di `creator-studio.html`). Role `creator` dapat melakukan CRUD penuh konten FlipPlay serta upload/ganti gambar cover/thumbnail (`FormData`, validasi tipe & ukuran file, `_method=PATCH` spoofing, penyimpanan di disk `public`).
- **Cara Penggunaan:**
  1. Login menggunakan akun **Creator** (`creator@flipplay.test` / `password123`), lalu klik menu **Creator Studio** di navbar.
  2. Isi form **Tambah Konten Baru**, pilih file cover/thumbnail (JPG/JPEG/PNG/WEBP, maks 10 MB), lalu klik **Publikasikan Konten**.
  3. Klik **Edit** pada baris tabel untuk memperbarui konten/cover, **Buka URL** untuk melihat gambar publik, atau **Hapus** untuk menghapus konten beserta file thumbnail-nya.
  4. Jika akun role `user` mencoba mengakses `creator-studio.html` atau endpoint `/api/creator-studio/*`, akses otomatis ditolak (`403 Forbidden` / redirect oleh route guard).

---

## Struktur Folder Proyek

```text
demoModul4/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php             # Register, login, me, logout (JWT)
│   │   │   ├── CreatorStudioController.php    # CRUD konten + upload thumbnail (khusus creator)
│   │   │   ├── MediaController.php            # Katalog publik (index/show) & write media
│   │   │   ├── UserCollectionController.php   # Custom action attach/detach koleksi pengguna
│   │   │   └── MediaWebController.php         # Integrasi Blade HTML (/media)
│   │   ├── Middleware/
│   │   │   └── CheckRole.php                  # Middleware otorisasi RBAC (alias 'role')
│   │   ├── Requests/                          # Form Request Validation (422)
│   │   └── Resources/                         # MediaResource (thumbnail_url) & UserResource
│   └── Models/                                # User (JWTSubject) & Media (Many-to-Many)
├── config/
│   ├── auth.php                               # Guard 'api' driver 'jwt'
│   ├── jwt.php                                # Konfigurasi algoritma, TTL, & blacklist JWT
│   └── cors.php                               # Konfigurasi CORS (CORS_ALLOWED_ORIGINS)
├── database/
│   ├── migrations/                            # Tabel media, pivot media_user, kolom role & thumbnail
│   └── seeders/                               # CreatorSeeder & DatabaseSeeder
├── frontend/                                  # Frontend HTML Semantik + Tailwind CSS v4 + Vanilla JS
│   ├── assets/flipplay-hero-bg.jpg            # Background hero landing page FlipPlay
│   ├── index.html                             # Landing page, The Vibe Grid, Koleksi, Contact Form & Footer
│   ├── login.html                             # Halaman login JWT
│   ├── register.html                          # Halaman registrasi (role default 'user')
│   ├── creator-studio.html                    # Halaman Creator Studio (route guard role 'creator')
│   ├── css/style.css                          # Stylesheet pelengkap tema FlipPlay
│   └── js/
│       ├── config.js                          # Konfigurasi Base URL API terpusat
│       ├── api.js                             # Fungsi apiFetch terpusat, handleExpiredSession (401), logout, nav toggle
│       ├── auth.js                            # Logika login & register
│       ├── app.js                             # The Vibe Grid (Unified Search, Aura Discovery), koleksi & validasi kontak
│       └── studio.js                          # Logika Creator Studio (CRUD + FormData upload + PATCH spoofing)
├── routes/
│   ├── api.php                                # Pemisahan Public Route & Protected Route Group
│   └── web.php                                # Route tampilan Blade (/media)
├── API.md                                     # Dokumentasi lengkap seluruh endpoint REST API
├── .env.example                               # Template environment variable tanpa kredensial sensitif
└── FlipPlay_API_Modul5_Postman_Collection.json # Koleksi Postman siap import
```

---

## Akun Demo (Hasil Seeder)

| Role | Nama | Email | Password | Akses |
| :---: | :--- | :--- | :--- | :--- |
| **`creator`** | FlipPlay Official Creator | `creator@flipplay.test` | `password123` | Katalog, Koleksi, & **Creator Studio** (CRUD + Upload Thumbnail) |
| **`creator`** | Sakura Anime Studio | `studio@flipplay.test` | `password123` | Katalog, Koleksi, & **Creator Studio** |
| **`user`** | Ahmad Fauzi | `ahmad@flipplay.test` | `password123` | Katalog & Koleksi Pribadi *(Menu Creator Studio disembunyikan, akses ditolak 403)* |
| **`user`** | Siti Nurhaliza | `siti@flipplay.test` | `password123` | Katalog & Koleksi Pribadi *(Menu Creator Studio disembunyikan, akses ditolak 403)* |

---

## Cara Instalasi & Konfigurasi

1. **Clone repository:**
   ```powershell
   git clone https://github.com/safira08/PemrogramanWEB233.git
   cd PemrogramanWEB233
   ```
2. **Install dependensi backend:**
   ```powershell
   composer install
   ```
3. **Salin file environment & sesuaikan konfigurasi database MySQL (`flipplay_db`) di `.env`:**
   ```powershell
   copy .env.example .env
   ```
4. **Generate Application Key dan JWT Secret:**
   ```powershell
   php artisan key:generate
   php artisan jwt:secret
   ```
5. **Nyalakan MySQL (Laragon `Start All`), buat database `flipplay_db`, lalu jalankan migrasi + seeder:**
   ```powershell
   php artisan migrate:fresh --seed
   ```
6. **Buat symbolic link storage public:**
   ```powershell
   php artisan storage:link
   ```

---

## Cara Menjalankan Proyek (Backend & Frontend)

### 1. Menjalankan Backend (Laravel API)
Pastikan **Laragon (`Start All`)** sudah aktif, lalu jalankan di Terminal VS Code:
```powershell
php artisan serve
```
Backend berjalan di: `http://127.0.0.1:8000` (API: `http://127.0.0.1:8000/api`)

### 2. Menjalankan Frontend
Pilih salah satu cara berikut:
- **Cara A (VS Code Live Server):** Klik kanan pada file `frontend/index.html` di VS Code ➔ pilih **Open with Live Server**.
- **Cara B (Built-in PHP Server di terminal kedua):**
  ```powershell
  php -S 127.0.0.1:5500 -t frontend
  ```
  Lalu buka browser di: `http://127.0.0.1:5500/index.html`

> **Base URL API Frontend:** Dikonfigurasi terpusat di [`frontend/js/config.js`](frontend/js/config.js) (`const API_BASE_URL = 'http://127.0.0.1:8000/api'`).

---

## Dokumentasi Endpoint API & Pengujian Postman

- Dokumentasi tabel endpoint lengkap tersedia di **[`API.md`](API.md)**.
- File Postman Collection tersedia di **[`FlipPlay_API_Modul5_Postman_Collection.json`](FlipPlay_API_Modul5_Postman_Collection.json)**.
- Automated test PHPUnit dapat dijalankan dengan:
  ```powershell
  php artisan test --testdox
  ```

---

## Ringkasan Deploy Readiness (Modul 6)

Sebelum deploy backend ke **Railway** dan frontend statis (`frontend/`) ke **Vercel**:
1. Pastikan `.env` masuk `.gitignore` dan tidak ikut ter-push; gunakan `.env.example` sebagai acuan variabel.
2. Di server production, atur `APP_ENV=production`, `APP_DEBUG=false`, generate ulang `APP_KEY` & `JWT_SECRET` khusus production, serta `LOG_CHANNEL=stderr` & `LOG_STDERR_FORMATTER=\Monolog\Formatter\JsonFormatter`.
3. Pasang Persistent Volume di `/app/storage/app/public` lalu jalankan `php artisan migrate --force` dan `php artisan storage:link`.
4. Ubah `API_BASE_URL` di `frontend/js/config.js` mengarah ke domain backend `*.up.railway.app/api`, dan ubah `CORS_ALLOWED_ORIGINS` di backend menjadi domain frontend `https://<nama-app>.vercel.app`.
