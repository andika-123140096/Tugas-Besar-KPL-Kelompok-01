<?php

namespace App\Http\Requests\Owner;

use App\Models\StoreSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateStoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', StoreSetting::class);
    }

    public function rules(): array
    {
        return [
            'shipping_fee' => ['bail', 'required', 'integer', 'min:0', 'max:'.StoreSetting::MAX_SHIPPING_FEE],
            'qris_image' => ['bail', 'nullable', 'file', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'shipping_fee.required' => 'Ongkir wajib diisi.',
            'shipping_fee.integer' => 'Ongkir harus berupa rupiah bulat.',
            'shipping_fee.min' => 'Ongkir minimal Rp0.',
            'shipping_fee.max' => 'Ongkir maksimal Rp1.000.000.',
            'qris_image.file' => 'Pilih file gambar QRIS.',
            'qris_image.uploaded' => 'Gambar QRIS gagal diunggah. Pilih JPEG/PNG maksimal 2 MiB.',
            'qris_image.max' => 'Gambar QRIS maksimal 2 MiB (2.097.152 byte).',
        ];
    }
}
