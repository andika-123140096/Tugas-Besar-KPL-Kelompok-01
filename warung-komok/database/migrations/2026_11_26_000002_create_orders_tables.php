<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->char('id', 26)->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('recipient_name', 100);
            $table->string('recipient_phone', 20);
            $table->string('shipping_address', 255);
            $table->string('shipping_landmark', 255)->nullable();
            $table->string('shipping_village', 100);
            $table->string('shipping_district', 100);
            $table->string('shipping_regency', 100);
            $table->string('shipping_province', 100);
            $table->string('note', 255)->nullable();
            $table->unsignedInteger('shipping_fee');
            $table->unsignedBigInteger('total');
            $table->dateTime('expires_at');
            $table->string('payment_proof_path', 100)->nullable();
            $table->string('qris_image_path', 100);
            $table->string('rejection_reason', 200)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
            $table->index(['status', 'completed_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->char('order_id', 26);
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->char('product_id', 26)->nullable();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->string('product_name', 150);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE orders ADD CONSTRAINT chk_orders_status CHECK (status IN ('menunggu_pembayaran', 'menunggu_verifikasi', 'dibayar', 'dikirim', 'selesai', 'dibatalkan', 'ditolak'))");
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_shipping_fee_non_negative CHECK (shipping_fee >= 0)');
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_total_non_negative CHECK (total >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_quantity_positive CHECK (quantity > 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_unit_price_non_negative CHECK (unit_price >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_subtotal_non_negative CHECK (subtotal >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
