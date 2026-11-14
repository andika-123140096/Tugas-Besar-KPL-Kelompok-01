<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isLocked();
    }

    public function rules(): array
    {
        return ['current_password' => ['required', 'string', 'max:128']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'min.string' => ':attribute minimal :min karakter.', 'max.string' => ':attribute maksimal :max karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.'];
    }

    public function attributes(): array
    {
        return ['current_password' => 'Password saat ini', 'password' => 'Password baru', 'password_confirmation' => 'Konfirmasi password baru'];
    }
}
