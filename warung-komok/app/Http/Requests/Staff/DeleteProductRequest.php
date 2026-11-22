<?php



namespace App\Http\Requests\Staff;



use App\Models\Product;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Support\Facades\Gate;



class DeleteProductRequest extends FormRequest

{

    public function authorize(): bool

    {

        return Gate::allows('manageProducts', Product::class);

    }



    public function rules(): array

    {

        return [];

    }

}

