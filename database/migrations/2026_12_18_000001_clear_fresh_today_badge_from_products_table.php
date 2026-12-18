<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('products')
            ->whereRaw('LOWER(TRIM(badge)) = ?', ['fresh today'])
            ->update(['badge' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left empty: "Fresh Today" is invalid for Pre-Order (PO) products.
    }
};
