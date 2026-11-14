<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['password' => ['required', 'string', 'min:10', 'max:128', 'confirmed'], 'password_confirmation' => ['required', 'string', 'max:128']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'min.string' => ':attribute minimal :min karakter.', 'max.string' => ':attribute maksimal :max karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.'];
    }

    public function attributes(): array
    {
        return ['password' => 'Password baru', 'password_confirmation' => 'Konfirmasi password baru'];
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }
        throw new HttpResponseException(response()->view('auth.reset-password', [
            'token' => $this->route('token'), 'errors' => (new ViewErrorBag)->put('default', $validator->errors()),
        ], 422));
    }
}
