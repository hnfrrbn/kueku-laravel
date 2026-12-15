<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu_bayar',
                'lunas',
                'diproses',
                'siap_kirim',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_bayar')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('orders')
            ->where('status', 'lunas')
            ->update(['status' => 'diproses']);

        Schema::table('orders', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu_bayar',
                'diproses',
                'siap_kirim',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_bayar')->change();
        });
    }
};
