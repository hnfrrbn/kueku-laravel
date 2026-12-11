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
        Schema::create('testimonials', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name');
            $table->string('city');
            $table->string('ordered_item');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('quote');
            $table->timestamps();
        });

        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('whatsapp_number', 32)->default('081384665386');
            $table->string('bank_name', 64)->default('SeaBank');
            $table->string('bank_account', 64)->default('901448990161');
            $table->string('bank_holder', 128)->default('Hanif R (Dapur Kueku)');
            $table->string('qris_image')->default('/images/qris-kueku.jpeg');
            $table->string('qris_merchant_name')->default('Kueku Dapur Ibu');
            $table->string('qris_nmid', 64)->default('ID1026618653335');
            $table->string('po_cutoff_hour', 10)->default('20:00');
            $table->unsignedBigInteger('free_shipping_min')->default(250000);
            $table->unsignedBigInteger('courier_fee')->default(15000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('testimonials');
    }
};
