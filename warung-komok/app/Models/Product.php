<?php



namespace App\Models;



use Illuminate\Database\Eloquent\Concerns\HasUlids;

use Illuminate\Database\Eloquent\Model;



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

}

