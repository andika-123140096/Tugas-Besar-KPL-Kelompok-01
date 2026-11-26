<?php

namespace App\Http\Requests\Cart;

use App\Models\CartItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', CartItem::class);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'string', 'size:26', 'regex:/\A[0-9A-Za-z]{26}\z/'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'product_id.*' => 'Produk tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'Produk',
            'quantity' => 'Jumlah',
        ];
    }
}
