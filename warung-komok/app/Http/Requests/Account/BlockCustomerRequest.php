<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class BlockCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('block', $this->route('user'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Alasan blokir wajib diisi.', 'reason.string' => 'Alasan blokir harus berupa teks.', 'reason.max' => 'Alasan blokir maksimal 255 karakter.'];
    }
}
