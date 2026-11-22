<?php



namespace App\Http\Controllers;



use App\Models\Product;

use Illuminate\Contracts\View\View;

use Illuminate\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Schema;



class CatalogController extends Controller

{

    public function index(): View

    {

        $products = Schema::hasTable('products')

            ? Product::query()->orderByDesc('created_at')->paginate(12)

            : new LengthAwarePaginator([], 0, 12);



        return view('welcome', [

            'products' => $products,

        ]);

    }

}

