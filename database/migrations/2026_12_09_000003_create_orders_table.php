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
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->string('customer_name');
            $table->string('customer_phone', 32);
            $table->string('delivery_method', 50);
            $table->date('delivery_date')->index();
            $table->string('delivery_session', 50);
            $table->text('address');
            $table->text('greeting_card')->nullable();
            $table->string('payment_method', 50)->default('QRIS');
            $table->string('promo_code', 50)->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->enum('status', [
                'menunggu_bayar',
                'diproses',
                'siap_kirim',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_bayar')->index();
            $table->timestamp('payment_confirmed_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->boolean('slot_deducted')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
