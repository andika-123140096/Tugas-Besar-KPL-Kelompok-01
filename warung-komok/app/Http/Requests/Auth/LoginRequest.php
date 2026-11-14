<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return ['username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:128']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.'];
    }

    public function attributes(): array
    {
        return ['username' => 'Username', 'password' => 'Password'];
    }
}
