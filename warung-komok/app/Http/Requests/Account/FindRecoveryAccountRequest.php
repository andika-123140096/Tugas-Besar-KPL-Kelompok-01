<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class FindRecoveryAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', User::class);
    }

    public function rules(): array
    {
        return ['username' => ['nullable', 'string', 'max:30']];
    }

    public function messages(): array
    {
        return ['username.string' => 'Username harus berupa teks.', 'username.max' => 'Username maksimal 30 karakter.'];
    }

    protected function getRedirectUrl(): string
    {
        return route($this->routeIs('owner.*') ? 'owner.staff.index' : 'staff.customers.index');
    }
}
