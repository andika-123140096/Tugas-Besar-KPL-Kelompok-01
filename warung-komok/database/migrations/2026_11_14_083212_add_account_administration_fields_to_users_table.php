<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('blocked_reason', 255)->nullable();
            $table->unsignedBigInteger('session_version')->default(0);
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('blocked_reason')->orWhere('session_version', '>', 0)->exists()) {
            throw new RuntimeException('Rollback memerlukan pemetaan alasan blokir dan versi sesi agar akses yang dicabut tidak hidup kembali.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['blocked_reason', 'session_version']);
        });
    }
};
