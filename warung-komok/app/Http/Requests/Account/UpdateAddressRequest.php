<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageAddress', $this->user());
    }

    public function rules(): array
    {
        return ['village' => ['required', 'string', Rule::in(array_keys(config('service_areas.villages')))],
            'address' => ['required', 'string', 'max:255'], 'delivery_landmark' => ['nullable', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.', 'village.in' => 'Pilih desa/kelurahan dalam wilayah layanan.'];
    }

    public function attributes(): array
    {
        return ['village' => 'Desa/kelurahan', 'address' => 'Alamat lengkap', 'delivery_landmark' => 'Patokan'];
    }
}
