<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->user());
    }

    public function rules(): array
    {
        return ['full_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/\A\+?[0-9]+\z/']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.', 'phone.regex' => 'Nomor telepon hanya boleh berisi angka dan tanda + di awal.'];
    }

    public function attributes(): array
    {
        return ['full_name' => 'Nama lengkap', 'phone' => 'Nomor telepon'];
    }
}
