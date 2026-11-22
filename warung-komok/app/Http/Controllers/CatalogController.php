<?php



namespace App\Http\Controllers;



use App\Models\Product;

use Illuminate\Contracts\View\View;



class CatalogController extends Controller

{

    public function index(): View

    {

        $products = Product::query()

            ->orderByDesc('created_at')

            ->paginate(12);



        return view('welcome', [

            'products' => $products,

        ]);

    }

}

