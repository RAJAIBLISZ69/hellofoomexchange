<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('swap_orders', function (Blueprint $table) {
            $table->unique('deposit_transaction_hash', 'swap_orders_deposit_transaction_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::table('swap_orders', function (Blueprint $table) {
            $table->dropUnique('swap_orders_deposit_transaction_hash_unique');
        });
    }
};
