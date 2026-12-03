<?php

namespace App\Models;

use Database\Factories\StoreSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    /** @use HasFactory<StoreSettingFactory> */
    use HasFactory;

    public const CREATED_AT = null;

    public const MAX_SHIPPING_FEE = 1_000_000;

    public $incrementing = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['shipping_fee' => 'integer', 'updated_at' => 'immutable_datetime'];
    }
}
