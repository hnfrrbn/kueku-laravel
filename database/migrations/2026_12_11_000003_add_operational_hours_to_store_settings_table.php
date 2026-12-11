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
            $table->boolean('is_store_open')
                ->default(true)
                ->after('po_cutoff_hour');
            $table->string('open_hour', 10)
                ->default('07:00')
                ->after('is_store_open');
            $table->string('close_hour', 10)
                ->default('20:00')
                ->after('open_hour');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn(['is_store_open', 'open_hour', 'close_hour']);
        });
    }
};
