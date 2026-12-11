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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 64)->index();
            $table->text('description');
            $table->string('portion_info')->nullable();
            $table->string('image')->default('/images/fudgy-brownies-sekat.jpg');
            $table->json('variants');
            $table->json('toppings');
            $table->unsignedBigInteger('base_price')->default(0);
            $table->unsignedBigInteger('original_price')->nullable();
            $table->unsignedInteger('min_order')->default(1);
            $table->unsignedInteger('daily_quota')->default(12);
            $table->unsignedInteger('remaining_slot')->default(12);
            $table->boolean('is_bundle')->default(false);
            $table->string('badge')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
