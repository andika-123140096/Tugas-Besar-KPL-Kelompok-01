<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/\\A[A-Za-z0-9._-]+\\z/', Rule::unique(User::class, 'username')],
            'phone' => ['required', 'string', 'max:20', 'regex:/\\A\\+?[0-9]+\\z/'],
            'password' => ['required', 'string', 'min:10', 'max:128', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf Latin, angka, titik, underscore, dan tanda minus.',
            'username.unique' => 'Username sudah digunakan.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda + di awal.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ];
    }

    public function attributes(): array
    {
        return ['full_name' => 'Nama lengkap', 'username' => 'Username', 'phone' => 'Nomor telepon',
            'password' => 'Password', 'password_confirmation' => 'Konfirmasi password'];
    }
}
