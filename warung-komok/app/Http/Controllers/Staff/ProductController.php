<?php



namespace App\Http\Controllers\Staff;



use App\Http\Controllers\Controller;

use App\Http\Requests\Staff\DeleteProductRequest;

use App\Http\Requests\Staff\StoreProductRequest;

use App\Http\Requests\Staff\UpdateProductRequest;

use App\Models\Product;

use App\Services\ImageUpload;

use App\Services\ProductCatalog;

use Illuminate\Http\RedirectResponse;

use Illuminate\Http\Response;

use Illuminate\Support\Facades\Gate;



class ProductController extends Controller

{

    public function index(): Response

    {

        Gate::authorize('manageProducts', Product::class);



        $products = Product::query()

            ->orderByDesc('created_at')

            ->paginate(15);



        return response()->view('staff.products.index', [

            'products' => $products,

        ])->header('Cache-Control', 'no-store, private');

    }



    public function create(): Response

    {

        Gate::authorize('manageProducts', Product::class);



        return response()->view('staff.products.create')

            ->header('Cache-Control', 'no-store, private');

    }



    public function store(StoreProductRequest $request, ProductCatalog $catalog): RedirectResponse

    {

        $catalog->create(

            $request->user(),

            $request->validated(),

            $request->file('photo'),

            $request->ip(),

        );



        return redirect()

            ->route('staff.products.index')

            ->with('status', 'Produk berhasil ditambahkan.');

    }



    public function edit(Product $product, ImageUpload $images): Response

    {

        Gate::authorize('manageProducts', Product::class);



        return response()->view('staff.products.edit', [

            'product' => $product,

            'hasPhoto' => $images->exists($product->photo_path),

        ])->header('Cache-Control', 'no-store, private');

    }



    public function update(UpdateProductRequest $request, Product $product, ProductCatalog $catalog): RedirectResponse

    {

        $catalog->update(

            $request->user(),

            $product,

            $request->validated(),

            $request->file('photo'),

            $request->ip(),

        );



        return redirect()

            ->route('staff.products.index')

            ->with('status', 'Produk berhasil diperbarui.');

    }



    public function confirmDelete(Product $product): Response

    {

        Gate::authorize('manageProducts', Product::class);



        return response()->view('staff.products.delete', [

            'product' => $product,

        ])->header('Cache-Control', 'no-store, private');

    }



    public function destroy(DeleteProductRequest $request, Product $product, ProductCatalog $catalog): RedirectResponse

    {

        $catalog->delete(

            $request->user(),

            $product,

            $request->ip(),

        );



        return redirect()

            ->route('staff.products.index')

            ->with('status', 'Produk berhasil dihapus.');

    }

}

