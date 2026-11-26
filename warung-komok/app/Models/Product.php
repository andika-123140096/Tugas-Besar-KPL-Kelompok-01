<?php



namespace App\Models;



use Illuminate\Database\Eloquent\Concerns\HasUlids;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\HasMany;



class Product extends Model

{

    use HasUlids;



    protected $fillable = [

        'name',

        'description',

        'price',

        'stock',

        'photo_path',

    ];



    protected function casts(): array

    {

        return [

            'price' => 'integer',

            'stock' => 'integer',

            'created_at' => 'immutable_datetime',

            'updated_at' => 'immutable_datetime',

        ];

    }



    /** @return HasMany<CartItem, $this> */

    public function cartItems(): HasMany

    {

        return $this->hasMany(CartItem::class);

    }



    /** @return HasMany<OrderItem, $this> */

    public function orderItems(): HasMany

    {

        return $this->hasMany(OrderItem::class);

    }

}

