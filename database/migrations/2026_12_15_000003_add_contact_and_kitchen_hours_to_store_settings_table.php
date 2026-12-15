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
            $table->string('instagram_handle', 80)
                ->default('@kueku.dapuribu')
                ->after('pickup_maps_url');
            $table->string('contact_email', 120)
                ->default('halo@kueku.id')
                ->after('instagram_handle');
            $table->string('kitchen_hours_weekday', 80)
                ->default('08.00 – 17.30 WIB')
                ->after('contact_email');
            $table->string('kitchen_hours_saturday', 80)
                ->default('08.00 – 17.00 WIB')
                ->after('kitchen_hours_weekday');
            $table->string('kitchen_hours_sunday', 80)
                ->default('08.00 – 14.00 WIB (Pickup & PO)')
                ->after('kitchen_hours_saturday');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'instagram_handle',
                'contact_email',
                'kitchen_hours_weekday',
                'kitchen_hours_saturday',
                'kitchen_hours_sunday',
            ]);
        });
    }
};
