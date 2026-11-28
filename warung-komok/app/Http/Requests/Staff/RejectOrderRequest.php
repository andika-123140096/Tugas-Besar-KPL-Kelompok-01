<?php

namespace App\Http\Requests\Staff;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RejectOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageOrders', Order::class);
    }

    protected function prepareForValidation(): void
    {
        $reason = $this->input('rejection_reason');
        if (is_string($reason)) {
            $this->merge(['rejection_reason' => trim($reason)]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['bail', 'required', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.string' => 'Alasan penolakan harus berupa teks.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 200 karakter.',
        ];
    }
}
