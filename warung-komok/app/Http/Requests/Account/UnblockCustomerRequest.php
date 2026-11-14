<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UnblockCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('unblock', $this->route('user'));
    }

    public function rules(): array
    {
        return [];
    }
}
