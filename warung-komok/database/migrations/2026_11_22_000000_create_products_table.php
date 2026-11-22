<?php



use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Schema;



return new class extends Migration

{

    public function up(): void

    {

        Schema::create('products', function (Blueprint $table): void {

            $table->char('id', 26)->primary();

            $table->string('name', 150);

            $table->text('description');

            $table->unsignedInteger('price');

            $table->unsignedInteger('stock');

            $table->string('photo_path', 100)->nullable();

            $table->timestamps();

        });



        if (DB::getDriverName() !== 'sqlite') {

            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_price_non_negative CHECK (price >= 0)');

            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_stock_non_negative CHECK (stock >= 0)');

        }

    }



    public function down(): void

    {

        Schema::dropIfExists('products');

    }

};

