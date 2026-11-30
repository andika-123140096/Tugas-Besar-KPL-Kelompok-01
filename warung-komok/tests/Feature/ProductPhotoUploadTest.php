<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_product_photos_accept_dimensions_above_2048_in_both_directions(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Photo-dimension test requires GD to create a valid synthetic image.');
        }

        $staff = User::factory()->staf()->create();
        $this->actingAs($staff)->withSession(['_token' => 'test-token']);

        foreach ([[2049, 10], [10, 2049]] as $index => [$width, $height]) {
            $name = 'Product '.$index;
            $this->post(route('staff.products.store'), [
                '_token' => 'test-token',
                'name' => $name,
                'description' => 'Product description',
                'price' => '16000',
                'stock' => '8',
                'photo' => UploadedFile::fake()->image('product.png', $width, $height),
            ])->assertRedirect(route('staff.products.index'))->assertSessionHasNoErrors();

            $product = Product::query()->where('name', $name)->firstOrFail();
            Storage::disk('local')->assertExists($product->photo_path);
            $dimensions = getimagesizefromstring(Storage::disk('local')->get($product->photo_path));

            $this->assertSame([$width, $height], array_slice($dimensions, 0, 2));
        }
    }
}
