<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DeleteStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('delete', $this->route('user'));
    }

    public function rules(): array
    {
        return ['confirmation_username' => ['required', 'string', 'max:30']];
    }

    public function messages(): array
    {
        return ['confirmation_username.required' => 'Ketik username akun staf untuk mengonfirmasi penghapusan.',
            'confirmation_username.string' => 'Username konfirmasi harus berupa teks.', 'confirmation_username.max' => 'Username konfirmasi maksimal 30 karakter.'];
    }
}
