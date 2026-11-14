<?php

namespace Database\Factories;

use App\Models\StoreSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoreSetting> */
class StoreSettingFactory extends Factory
{
    public function definition(): array
    {
        return ['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null];
    }
}
