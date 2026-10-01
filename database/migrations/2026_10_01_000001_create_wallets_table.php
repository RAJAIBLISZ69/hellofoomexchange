<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('address', 128);
            $table->string('chain', 20);
            $table->string('provider', 40);
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->unique(['chain', 'address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
