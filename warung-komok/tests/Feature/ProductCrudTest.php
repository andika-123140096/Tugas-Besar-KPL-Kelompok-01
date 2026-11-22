<?php



namespace Tests\Feature;



use App\AuditAction;

use App\Models\Product;

use App\Models\User;

use App\Services\ImageUpload;

use Illuminate\Foundation\Testing\RefreshDatabase;

use Illuminate\Http\UploadedFile;

use Illuminate\Support\Facades\Storage;

use Tests\TestCase;



class ProductCrudTest extends TestCase

{

    use RefreshDatabase;



    protected function setUp(): void

    {

        parent::setUp();

        $this->withoutVite();

        Storage::fake('local');

        Storage::fake('public');

    }



    public function test_staff_can_create_update_list_and_delete_products_with_atomic_audit(): void

    {

        $staff = User::factory()->staf()->create();

        $this->actingAs($staff)->withSession(['_token' => 'test-token']);

        $photo = function_exists('imagecreatetruecolor') ? UploadedFile::fake()->image('product.png', 40, 50) : null;



        $this->post(route('staff.products.store'), [

            '_token' => 'test-token',

            'name' => 'Beras 1 kg',

            'description' => 'Beras pilihan',

            'price' => '16000',

            'stock' => '8',

            ...($photo ? ['photo' => $photo] : []),

        ])->assertRedirect(route('staff.products.index'));



        $product = Product::query()->firstOrFail();

        $this->assertSame(26, strlen($product->getKey()));

        if ($photo !== null) {

            $this->assertTrue(Storage::disk('local')->exists($product->photo_path));

        }

        $this->assertDatabaseHas('audit_logs', [

            'action' => AuditAction::ProductCreated->value,

            'target_id' => $product->getKey(),

        ]);



        $this->get(route('staff.products.index'))->assertOk()->assertSee('Beras 1 kg');

        $this->get(route('home'))->assertOk()->assertSee('Beras 1 kg');



        $oldPhoto = $product->photo_path;

        $this->put(route('staff.products.update', $product), [

            '_token' => 'test-token',

            'name' => 'Beras Premium 1 kg',

            'description' => 'Beras pulen',

            'price' => '18000',

            'stock' => '5',

            'remove_photo' => '1',

        ])->assertRedirect(route('staff.products.index'));



        $product->refresh();

        $this->assertSame('Beras Premium 1 kg', $product->name);

        $this->assertSame(18000, $product->price);

        $this->assertSame(5, $product->stock);

        $this->assertNull($product->photo_path);

        if ($oldPhoto !== null) {

            $this->assertFalse(Storage::disk('local')->exists($oldPhoto));

        }

        $this->assertDatabaseHas('audit_logs', [

            'action' => AuditAction::ProductUpdated->value,

            'target_id' => $product->getKey(),

        ]);



        $this->delete(route('staff.products.destroy', $product), [

            '_token' => 'test-token',

        ])->assertRedirect(route('staff.products.index'));



        $this->assertDatabaseMissing('products', ['id' => $product->getKey()]);

        $this->assertDatabaseHas('audit_logs', [

            'action' => AuditAction::ProductDeleted->value,

            'target_id' => $product->getKey(),

        ]);

    }



    public function test_invalid_product_input_and_non_image_upload_are_rejected(): void

    {

        $staff = User::factory()->staf()->create();

        $this->actingAs($staff)->withSession(['_token' => 'test-token']);



        $this->from(route('staff.products.create'))

            ->post(route('staff.products.store'), [

                '_token' => 'test-token',

                'name' => '',

                'description' => 'Deskripsi',

                'price' => '-100',

                'stock' => '3',

                'photo' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),

            ])

            ->assertRedirect(route('staff.products.create'))

            ->assertSessionHasErrors(['name', 'price', 'photo']);



        $this->assertDatabaseCount('products', 0);

        $this->assertDatabaseCount('audit_logs', 0);

    }



    public function test_non_staff_roles_receive_403_for_every_staff_product_route(): void

    {

        $product = Product::query()->create([

            'name' => 'Gula 1 kg',

            'description' => 'Gula pasir',

            'price' => 15000,

            'stock' => 4,

        ]);



        $routes = [

            ['get', route('staff.products.index')],

            ['get', route('staff.products.create')],

            ['post', route('staff.products.store')],

            ['get', route('staff.products.edit', $product)],

            ['put', route('staff.products.update', $product)],

            ['get', route('staff.products.destroy.confirm', $product)],

            ['delete', route('staff.products.destroy', $product)],

        ];



        foreach ([User::factory()->create(), User::factory()->owner()->create()] as $user) {

            $this->actingAs($user)->withSession(['_token' => 'test-token']);

            foreach ($routes as [$method, $url]) {

                $this->{$method}($url, ['_token' => 'test-token'])->assertForbidden();

            }

        }



        $lockedStaff = User::factory()->staf()->locked()->create();

        foreach ($routes as [$method, $url]) {

            $this->actingAs($lockedStaff)->withSession(['_token' => 'test-token']);

            $this->{$method}($url, ['_token' => 'test-token'])->assertRedirect(route('login'));

        }



        $this->assertDatabaseCount('products', 1);

        $this->assertDatabaseCount('audit_logs', 0);

    }



    public function test_public_photo_route_returns_reencoded_image_with_fixed_safe_headers(): void

    {

        if (! function_exists('imagecreatetruecolor')) {

            $this->markTestSkipped('Ekstensi GD tidak aktif.');

        }



        $photo = app(ImageUpload::class)->store(UploadedFile::fake()->image('product.jpg', 32, 24));

        $product = Product::query()->create([

            'name' => 'Foto',

            'description' => 'Produk dengan foto',

            'price' => 2000,

            'stock' => 1,

            'photo_path' => $photo,

        ]);



        $this->get(route('products.photo', $product))

            ->assertOk()

            ->assertHeader('Content-Type', 'image/jpeg')

            ->assertHeader('X-Content-Type-Options', 'nosniff')

            ->assertHeader('Content-Disposition', 'inline; filename="product.jpg"')

            ->assertHeader('Cache-Control', 'max-age=3600, public');

    }

}

