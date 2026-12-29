# FlipPlay

**FlipPlay** adalah aplikasi web hiburan digital untuk menjelajahi dan mengelola katalog **Anime**, **Drama**, **Manga**, dan **Light Novel** dalam satu platform. Proyek ini dibangun dari Modul 1 sampai Modul 6 menggunakan **Laravel REST API (PHP 8.5, MySQL, JWT, RBAC)** pada backend serta **HTML5 Semantik, Tailwind CSS v4, dan Vanilla JavaScript** pada frontend.

## Daftar Fitur & Cara Penggunaan

1. **Landing Page & Form Kontak**
   - Buka `http://127.0.0.1:5500/index.html` sebelum login untuk melihat beranda FlipPlay, 4 kategori utama (*Anime, Drama, Manga, Light Novel*), dan form kontak dengan validasi input.
2. **Autentikasi JWT (`Register`, `Login`, `Profil /me`, `Logout`)**
   - Daftar akun baru melalui `register.html` (otomatis mendapat role `user`), atau masuk lewat `login.html`.
   - Setelah login, klik avatar akun di pojok kanan atas untuk mengecek profil (`GET /api/auth/me`) atau **Logout** (token otomatis dinonaktifkan di blacklist JWT).
3. **Katalog *The Vibe Grid* (Pencarian Real-Time & Filter Aura)**
   - Setelah login, katalog dimuat dari `GET /api/media`.
   - Ketik judul/genre di kolom pencarian untuk menyaring secara real-time, pilih dropdown jenis media, atau klik tombol **Aura** (*Semua*, *High Energy*, *Melancholy*, *Binge Mode*).
4. **Koleksi Pribadi (Many-to-Many)**
   - Klik **+ Koleksi** pada kartu konten untuk menyimpan media ke **Koleksi Pribadi Saya** (duplikat ditolak dengan `409 Conflict`), atau klik **Hapus dari Koleksi** untuk menghapusnya.
5. **Creator Studio & Upload Thumbnail (RBAC Khusus `creator`)**
   - Login dengan akun `creator` lalu buka menu **Creator Studio** (`creator-studio.html`). Akun `user` otomatis ditolak oleh route guard & middleware `role:creator` (`403 Forbidden`).
   - Tambah, edit (`_method=PATCH`), atau hapus konten beserta upload gambar cover (`JPG/JPEG/PNG/WEBP`, maks 10 MB) yang disimpan pada disk `public`.

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
| :--- | :--- | :--- |
| `creator` | `creator@flipplay.test` | `password123` |
| `creator` | `studio@flipplay.test` | `password123` |
| `user` | `ahmad@flipplay.test` | `password123` |
| `user` | `siti@flipplay.test` | `password123` |

## Instalasi & Konfigurasi

1. Clone repository & install dependensi:
   ```powershell
   git clone https://github.com/safira08/PemrogramanWEB233.git
   cd PemrogramanWEB233
   composer install
   ```
2. Salin `.env.example` menjadi `.env`, sesuaikan koneksi MySQL (`flipplay_db`), lalu generate key:
   ```powershell
   copy .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   ```
3. Nyalakan MySQL (Laragon `Start All`), jalankan migrasi + seeder, dan buat symlink storage:
   ```powershell
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

## Cara Menjalankan Proyek

1. **Backend (Laravel API — `http://127.0.0.1:8000`):**
   ```powershell
   php artisan serve
   ```
2. **Frontend (`http://127.0.0.1:5500/index.html`):**
   ```powershell
   php -S 127.0.0.1:5500 -t frontend
   ```
   Base URL API dikonfigurasi terpusat di [`frontend/js/config.js`](frontend/js/config.js).

## Dokumentasi & Pengujian

- **Dokumentasi Endpoint API:** [`API.md`](API.md)
- **Template Environment:** [`.env.example`](.env.example) *(file `.env` dikecualikan melalui `.gitignore`)*
- **Postman Collection:** [`FlipPlay_API_Modul5_Postman_Collection.json`](FlipPlay_API_Modul5_Postman_Collection.json)
- **Automated Test:** `php artisan test --testdox`
