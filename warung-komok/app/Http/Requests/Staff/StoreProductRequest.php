<?php



namespace App\Http\Requests\Staff;



use App\Models\Product;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Support\Facades\Gate;



class StoreProductRequest extends FormRequest

{

    public function authorize(): bool

    {

        return Gate::allows('manageProducts', Product::class);

    }



    public function rules(): array

    {

        return [

            'name' => ['bail', 'required', 'string', 'max:150'],

            'description' => ['bail', 'required', 'string', 'max:5000'],

            'price' => ['bail', 'required', 'integer', 'min:0', 'max:4294967295'],

            'stock' => ['bail', 'required', 'integer', 'min:0', 'max:2147483647'],

            'photo' => ['bail', 'nullable', 'file', 'mimetypes:image/jpeg,image/png', 'max:2048'],

            'remove_photo' => ['sometimes', 'boolean'],

        ];

    }



    public function messages(): array

    {

        return [

            'name.required' => 'Nama produk wajib diisi.',

            'name.max' => 'Nama produk maksimal 150 karakter.',

            'description.required' => 'Deskripsi produk wajib diisi.',

            'description.max' => 'Deskripsi produk maksimal 5.000 karakter.',

            'price.required' => 'Harga wajib diisi.',

            'price.integer' => 'Harga harus berupa rupiah bulat.',

            'price.min' => 'Harga tidak boleh negatif.',

            'price.max' => 'Harga maksimal Rp4.294.967.295.',

            'stock.required' => 'Stok wajib diisi.',

            'stock.integer' => 'Stok harus berupa bilangan bulat.',

            'stock.min' => 'Stok tidak boleh negatif.',

            'stock.max' => 'Jumlah stok terlalu besar.',

            'photo.file' => 'Pilih foto produk berupa JPEG atau PNG.',

            'photo.mimetypes' => 'Foto produk harus berupa gambar JPEG atau PNG.',

            'photo.uploaded' => 'Foto gagal diunggah. Pilih JPEG/PNG maksimal 2 MiB.',

            'photo.max' => 'Foto produk maksimal 2 MiB.',

        ];

    }

}

