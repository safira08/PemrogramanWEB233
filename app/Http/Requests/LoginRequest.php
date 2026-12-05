<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class LoginRequest
 *
 * Form Request untuk memvalidasi kredensial login pengguna FlipPlay (POST /api/auth/login).
 */
class LoginRequest extends FormRequest
{
    /**
     * Mengizinkan siapa saja (public) untuk mengakses endpoint login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi input login.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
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
            'email.required' => 'Alamat email wajib diisi untuk login.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Password wajib diisi untuk login.',
        ];
    }
}
