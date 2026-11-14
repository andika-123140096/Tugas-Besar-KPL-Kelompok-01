<?php

namespace App\Http\Requests\Account;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class CreateStaffRequest extends RegisterRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', User::class);
    }

    public function rules(): array
    {
        return [...Arr::except(parent::rules(), ['password', 'password_confirmation']),
            'identity_confirmed' => ['accepted'], 'phone_confirmed' => ['accepted']];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'identity_confirmed.accepted' => 'Konfirmasi identitas staf sebelum membuat akun.',
            'phone_confirmed.accepted' => 'Konfirmasi kepemilikan nomor telepon sebelum membuat akun.'];
    }
}
