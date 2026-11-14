<?php

namespace App\Http\Requests\Account;

use Illuminate\Validation\Rule;

class ListAccountsRequest extends FindRecoveryAccountRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['active', 'reset', 'blocked'])],
            'page' => ['sometimes', 'integer', 'min:1']];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'q.string' => 'Pencarian harus berupa teks.', 'q.max' => 'Pencarian maksimal 100 karakter.',
            'status.string' => 'Status akun tidak valid.', 'status.in' => 'Status akun tidak valid.',
            'page.integer' => 'Nomor halaman tidak valid.', 'page.min' => 'Nomor halaman minimal 1.'];
    }
}
