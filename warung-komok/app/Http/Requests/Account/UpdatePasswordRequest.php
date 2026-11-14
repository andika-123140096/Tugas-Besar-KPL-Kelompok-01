<?php

namespace App\Http\Requests\Account;

class UpdatePasswordRequest extends ConfirmPasswordRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'password' => ['required', 'string', 'min:10', 'max:128', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'max:128']];
    }
}
