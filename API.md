# Dokumentasi Endpoint REST API — FlipPlay

Base URL lokal: `http://127.0.0.1:8000/api`  
Seluruh request ke endpoint yang memerlukan autentikasi wajib menyertakan header:
```http
Accept: application/json
Authorization: Bearer <JWT_TOKEN>
```

---

## Ringkasan Seluruh Endpoint API

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :---: | :---: | :--- |
| `POST` | `/api/auth/register` | Tidak | Publik | Mendaftarkan akun pengguna baru (role otomatis default `user`). |
| `POST` | `/api/auth/login` | Tidak | Publik | Login dengan email & password, mengembalikan token JWT dan data user. |
| `GET` | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Menampilkan profil pengguna yang sedang login beserta koleksinya. |
| `POST` | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Mengakhiri sesi dan memasukkan token JWT ke blacklist (tidak bisa dipakai ulang). |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan daftar katalog FlipPlay. Mendukung filter `?title=`, `?type=`, `?genre=`, `?search=`. |
| `GET` | `/api/media/{media}` | Tidak | Publik | Menampilkan detail satu media beserta info creator dan daftar pengguna yang mengoleksinya. |
| `POST` | `/api/media` | Ya (Bearer) | `creator` | Menambahkan media baru ke katalog FlipPlay (mendukung upload `thumbnail` via `FormData`). |
| `PUT/PATCH` | `/api/media/{media}` | Ya (Bearer) | `creator` | Memperbarui data media (gunakan `POST` + `_method=PATCH` untuk mengganti file `thumbnail`). |
| `DELETE` | `/api/media/{media}` | Ya (Bearer) | `creator` | Menghapus media dari katalog sekaligus menghapus file thumbnail-nya di storage public. |
| `GET` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menampilkan daftar konten pada Creator Studio beserta info creator & jumlah kolektor (`collectors_count`). |
| `GET` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Menampilkan detail satu konten pada Creator Studio. |
| `POST` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menambahkan konten baru melalui Creator Studio (mendukung `FormData` upload gambar `thumbnail`). |
| `PUT/PATCH` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Memperbarui konten melalui Creator Studio (gunakan `POST` + `_method=PATCH` untuk upload file). |
| `DELETE` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Menghapus konten melalui Creator Studio beserta file thumbnail di disk `public`. |
| `GET` | `/api/users` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar seluruh pengguna FlipPlay. |
| `GET` | `/api/users/{user}` | Ya (Bearer) | `user`, `creator` | Menampilkan detail satu pengguna beserta daftar koleksi medianya. |
| `GET` | `/api/users/{user}/collections` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar koleksi media pribadi milik seorang pengguna. |
| `POST` | `/api/users/{user}/collections` | Ya (Bearer) | `user`, `creator` | Menambahkan media ke koleksi pribadi pengguna (`attach`). Menolak duplikasi dengan `409 Conflict`. |
| `DELETE` | `/api/users/{user}/collections/{media}` | Ya (Bearer) | `user`, `creator` | Menghapus media dari koleksi pribadi pengguna (`detach`). |

---

## Spesifikasi Payload & Validasi Penting

### 1. Register (`POST /api/auth/register`)
```json
{
    "name": "Rina Kartika",
    "email": "rina@flipplay.test",
    "password": "password123"
}
```
- Status sukses: `201 Created` (role selalu `'user'`, field `role` di payload diabaikan demi keamanan RBAC).
- Status gagal validasi: `422 Unprocessable Content`.

### 2. Login (`POST /api/auth/login`)
```json
{
    "email": "creator@flipplay.test",
    "password": "password123"
}
```
- Status sukses: `200 OK` mengembalikan `{ message, user, token, token_type, expires_in }`.
- Status kredensial salah: `401 Unauthorized`.

### 3. Tambah / Update Konten Creator Studio (`multipart/form-data`)
- **Tambah:** `POST /api/creator-studio/media`
- **Update:** `POST /api/creator-studio/media/{media}` dengan field tambahan `_method = PATCH`

| Field | Aturan Validasi | Keterangan |
| :--- | :--- | :--- |
| `title` | `required`, `string`, `max:255`, `unique:media,title` | Judul konten wajib unik |
| `type` | `required`, `in:anime,drama,manga,light novel` | 4 jenis media resmi FlipPlay |
| `genre` | `required`, `string`, `max:100` | Genre konten |
| `release_year` | `nullable`, `integer`, `min:1800`, `max:2100` | Tahun rilis |
| `duration` | `nullable`, `integer`, `min:1` | Durasi / episode / chapter |
| `description` | `nullable`, `string` | Sinopsis konten |
| `thumbnail` | `nullable`, `image`, `mimes:jpg,jpeg,png,webp`, `max:10240` | File gambar cover (maks 10 MB, disimpan di disk `public`) |

---

## Ringkasan HTTP Status Code

| Status Code | Arti | Contoh Kondisi |
| :---: | :--- | :--- |
| `200` | OK | Berhasil mengambil, memperbarui, menghapus data, login, atau logout. |
| `201` | Created | Berhasil register, menambah konten media baru, atau menambah koleksi. |
| `401` | Unauthorized | Belum login, token JWT tidak valid, kedaluwarsa, atau sudah di-logout. |
| `403` | Forbidden | Sudah login sebagai `user`, tetapi mencoba mengakses endpoint khusus `creator`. |
| `404` | Not Found | Data media/user/koleksi dengan ID yang diminta tidak ditemukan. |
| `409` | Conflict | Mencoba menambahkan media yang sudah ada di koleksi pengguna yang sama. |
| `422` | Unprocessable Content | Input tidak lolos Form Request Validation (judul kosong/duplikat, tipe gambar salah, dll.). |
