<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class IssuePasswordLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('resetPassword', $this->route('user'));
    }

    public function rules(): array
    {
        return ['identity_confirmed' => ['accepted'], 'phone_confirmed' => ['accepted'], 'confirmed_phone' => ['required', 'string', 'max:20']];
    }

    public function messages(): array
    {
        return ['confirmed_phone.required' => 'Periksa kembali nomor tujuan sebelum membuat link.',
            'confirmed_phone.string' => 'Nomor tujuan tidak valid.', 'confirmed_phone.max' => 'Nomor tujuan tidak valid.',
            'identity_confirmed.accepted' => 'Konfirmasi identitas pemilik sebelum membuat link.',
            'phone_confirmed.accepted' => 'Konfirmasi kepemilikan nomor telepon sebelum membuat link.'];
    }
}
