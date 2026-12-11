<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('pickup_address', 500)
                ->default('Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730')
                ->after('po_cutoff_hour');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn('pickup_address');
        });
    }
};
