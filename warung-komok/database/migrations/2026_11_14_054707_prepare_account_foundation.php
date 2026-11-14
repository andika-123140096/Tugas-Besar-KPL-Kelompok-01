<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists() || DB::table('password_reset_tokens')->exists()
            || DB::table('sessions')->whereNotNull('user_id')->exists()) {
            throw new RuntimeException('Fondasi akun memerlukan pemetaan data lama sebelum migrasi. Data yang ada tidak diubah.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->renameColumn('name', 'full_name');
            $table->dropColumn(['email', 'email_verified_at', 'remember_token']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('full_name', 100)->change();
            $table->string('username', 30)
                ->collation(DB::getDriverName() === 'sqlite' ? 'nocase' : 'utf8mb4_unicode_ci')
                ->unique();
            $table->enum('role', ['pembeli', 'staf', 'owner'])->default('pembeli');
            $table->string('phone', 20);
            $table->string('address', 255)->nullable();
            $table->string('delivery_landmark', 255)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('regency', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->enum('lock_reason', ['reset', 'blocked'])->nullable();
        });

        Schema::table('sessions', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::drop('password_reset_tokens');
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at')->index();
            $table->dateTime('used_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_username', 30);
            $table->string('actor_role', 10);
            $table->string('action', 50)->index();
            $table->string('target_type', 50)->nullable();
            $table->string('target_id', 30)->nullable();
            $table->string('target_label', 100)->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at')->index();
        });

        DB::statement('CREATE TABLE store_settings (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY CHECK (id = 1),
            shipping_fee INT UNSIGNED NOT NULL CHECK (shipping_fee >= 0),
            qris_image_path VARCHAR(100) NULL,
            updated_at DATETIME NOT NULL
        )');
        DB::table('store_settings')->insert([
            'id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null, 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (DB::table('users')->exists() || DB::table('password_reset_tokens')->exists()
            || DB::table('audit_logs')->exists()
            || DB::table('store_settings')->where('shipping_fee', '!=', 0)->exists()
            || DB::table('store_settings')->whereNotNull('qris_image_path')->exists()) {
            throw new RuntimeException('Rollback ditolak karena fondasi sudah berisi data. Siapkan pemetaan data terlebih dahulu.');
        }

        Schema::drop('audit_logs');
        Schema::drop('store_settings');
        Schema::drop('password_reset_tokens');
        Schema::table('sessions', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'phone', 'address', 'delivery_landmark',
                'village', 'district', 'regency', 'province', 'locked_at', 'lock_reason']);
            $table->renameColumn('full_name', 'name');
            $table->string('name')->change();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
};
