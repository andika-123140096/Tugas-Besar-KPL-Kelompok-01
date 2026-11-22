<?php



namespace App\Http\Controllers;



use App\Models\Product;

use App\Services\ImageUpload;

use Illuminate\Http\Response;



class ProductPhotoController extends Controller

{

    public function show(Product $product, ImageUpload $images): Response

    {

        $path = $product->photo_path;

        abort_unless($images->exists($path), 404);



        $isPng = str_ends_with($path, '.png');



        return response($images->contents($path), 200, [

            'Content-Type' => $isPng ? 'image/png' : 'image/jpeg',

            'Content-Disposition' => 'inline; filename="product.'.($isPng ? 'png' : 'jpg').'"',

            'X-Content-Type-Options' => 'nosniff',

            'Cache-Control' => 'public, max-age=3600',

        ]);

    }

}

