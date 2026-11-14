<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('store_settings')->insertOrIgnore(['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null, 'updated_at' => now()]);
    }
}
