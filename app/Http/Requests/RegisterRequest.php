<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class RegisterRequest
 *
 * Form Request untuk memvalidasi pendaftaran pengguna baru FlipPlay (POST /api/auth/register).
 * Catatan Keamanan RBAC:
 * Field 'role' sengaja tidak divalidasi/diterima di sini agar pendaftar publik
 * selalu mendapatkan role default 'user' dan tidak bisa mendaftar sebagai 'creator'.
 */
class RegisterRequest extends FormRequest
{
    /**
     * Mengizinkan siapa saja (public) untuk mendaftar akun FlipPlay baru.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pendaftaran akun baru.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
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
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di FlipPlay, silakan gunakan email lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal harus terdiri dari 6 karakter.',
        ];
    }
}
