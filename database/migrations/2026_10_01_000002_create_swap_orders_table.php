<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swap_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('pay_asset', 12);
            $table->string('receive_asset', 12);
            $table->decimal('pay_amount', 36, 18);
            $table->decimal('expected_receive_amount', 36, 18);
            $table->decimal('quoted_rate', 36, 18);
            $table->string('deposit_address', 150);
            $table->string('deposit_network', 60);
            $table->string('receive_address', 150);
            $table->string('receive_network', 60);
            $table->string('status', 40)->default('awaiting_deposit');
            $table->timestamp('quote_expires_at');
            $table->string('deposit_transaction_hash', 150)->nullable();
            $table->string('payout_transaction_hash', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swap_orders');
    }
};
