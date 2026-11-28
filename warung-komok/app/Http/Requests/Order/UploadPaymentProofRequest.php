<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order && Gate::allows('uploadProof', $order);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'payment_proof' => ['bail', 'required', 'file', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payment_proof.required' => 'Pilih gambar bukti pembayaran sebelum mengirim.',
            'payment_proof.file' => 'Pilih file gambar bukti pembayaran.',
            'payment_proof.uploaded' => 'Bukti pembayaran gagal diunggah. Pilih JPEG/PNG maksimal 2 MiB.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 2 MiB (2.097.152 byte).',
        ];
    }
}
