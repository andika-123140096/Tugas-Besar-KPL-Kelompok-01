<?php



namespace App\Services;



use App\AuditAction;

use App\Models\AuditLog;

use App\Models\Product;

use App\Models\User;

use Illuminate\Http\UploadedFile;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Gate;

use Illuminate\Support\Facades\Log;

use Throwable;



class ProductCatalog

{

    public function __construct(private ImageUpload $images) {}



    /** @param array{name: string, description: string, price: int, stock: int} $attributes */

    public function create(User $actor, array $attributes, ?UploadedFile $photo, ?string $ipAddress): Product

    {

        Gate::forUser($actor)->authorize('manageProducts', Product::class);

        $photoPath = $photo ? $this->images->store($photo, 'photo') : null;

        $commitPending = false;



        try {

            $product = DB::transaction(function () use ($actor, $attributes, $photoPath, $ipAddress, &$commitPending): Product {

                $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);

                Gate::forUser($currentActor)->authorize('manageProducts', Product::class);



                $product = Product::query()->create([

                    'name' => trim($attributes['name']),

                    'description' => trim($attributes['description']),

                    'price' => (int) $attributes['price'],

                    'stock' => (int) $attributes['stock'],

                    'photo_path' => $photoPath,

                ]);



                AuditLog::query()->forceCreate([

                    'actor_id' => $currentActor->id,

                    'actor_username' => $currentActor->username,

                    'actor_role' => $currentActor->role->value,

                    'action' => AuditAction::ProductCreated,

                    'target_type' => 'product',

                    'target_id' => (string) $product->getKey(),

                    'target_label' => $product->name,

                    'metadata' => [

                        'price' => $product->price,

                        'stock' => $product->stock,

                        'has_photo' => $photoPath !== null,

                    ],

                    'ip_address' => $ipAddress,

                    'created_at' => now(),

                ]);



                $commitPending = true;



                return $product;

            });

        } catch (Throwable $exception) {

            if ($photoPath !== null && ! $commitPending) {

                $this->images->discard($photoPath);

            } elseif ($photoPath !== null) {

                Log::warning('Status commit produk baru belum dapat dipastikan; file foto dipertahankan.');

            }

            throw $exception;

        }



        return $product;

    }



    /** @param array{name: string, description: string, price: int, stock: int, remove_photo?: bool} $attributes */

    public function update(User $actor, Product $product, array $attributes, ?UploadedFile $photo, ?string $ipAddress): Product

    {

        Gate::forUser($actor)->authorize('manageProducts', Product::class);

        $newPhotoPath = $photo ? $this->images->store($photo, 'photo') : null;

        $removePhoto = (bool) ($attributes['remove_photo'] ?? false);

        $oldPhotoPath = null;

        $commitPending = false;



        try {

            $updated = DB::transaction(function () use ($actor, $product, $attributes, $newPhotoPath, $removePhoto, $ipAddress, &$oldPhotoPath, &$commitPending): Product {

                $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);

                Gate::forUser($currentActor)->authorize('manageProducts', Product::class);



                $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

                $previousPrice = $locked->price;

                $previousStock = $locked->stock;

                $currentPhoto = $locked->photo_path;



                $nextPhoto = $currentPhoto;

                if ($newPhotoPath !== null) {

                    $nextPhoto = $newPhotoPath;

                    $oldPhotoPath = $currentPhoto;

                } elseif ($removePhoto && $currentPhoto !== null) {

                    $nextPhoto = null;

                    $oldPhotoPath = $currentPhoto;

                }



                $locked->fill([

                    'name' => trim($attributes['name']),

                    'description' => trim($attributes['description']),

                    'price' => (int) $attributes['price'],

                    'stock' => (int) $attributes['stock'],

                    'photo_path' => $nextPhoto,

                ]);

                $locked->save();



                AuditLog::query()->forceCreate([

                    'actor_id' => $currentActor->id,

                    'actor_username' => $currentActor->username,

                    'actor_role' => $currentActor->role->value,

                    'action' => AuditAction::ProductUpdated,

                    'target_type' => 'product',

                    'target_id' => (string) $locked->getKey(),

                    'target_label' => $locked->name,

                    'metadata' => [

                        'previous_price' => $previousPrice,

                        'price' => $locked->price,

                        'previous_stock' => $previousStock,

                        'stock' => $locked->stock,

                        'photo_changed' => $nextPhoto !== $currentPhoto,

                    ],

                    'ip_address' => $ipAddress,

                    'created_at' => now(),

                ]);



                $commitPending = true;



                return $locked;

            });

        } catch (Throwable $exception) {

            if ($newPhotoPath !== null && ! $commitPending) {

                $this->images->discard($newPhotoPath);

            } elseif ($newPhotoPath !== null) {

                Log::warning('Status commit pembaruan produk belum dapat dipastikan; file foto dipertahankan.');

            }

            throw $exception;

        }



        if ($oldPhotoPath !== null) {

            try {

                $this->images->discard($oldPhotoPath);

            } catch (Throwable) {

                Log::warning('Foto produk lama belum dapat dibersihkan setelah pembaruan.');

            }

        }



        return $updated;

    }



    public function delete(User $actor, Product $product, ?string $ipAddress): void

    {

        Gate::forUser($actor)->authorize('manageProducts', Product::class);

        $oldPhotoPath = null;



        DB::transaction(function () use ($actor, $product, $ipAddress, &$oldPhotoPath): void {

            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            Gate::forUser($currentActor)->authorize('manageProducts', Product::class);



            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            $oldPhotoPath = $locked->photo_path;

            $label = $locked->name;

            $id = (string) $locked->getKey();



            $locked->delete();



            AuditLog::query()->forceCreate([

                'actor_id' => $currentActor->id,

                'actor_username' => $currentActor->username,

                'actor_role' => $currentActor->role->value,

                'action' => AuditAction::ProductDeleted,

                'target_type' => 'product',

                'target_id' => $id,

                'target_label' => $label,

                'metadata' => null,

                'ip_address' => $ipAddress,

                'created_at' => now(),

            ]);

        });



        if ($oldPhotoPath !== null) {

            try {

                $this->images->discard($oldPhotoPath);

            } catch (Throwable) {

                Log::warning('Foto produk terhapus belum dapat dibersihkan.');

            }

        }

    }

}

