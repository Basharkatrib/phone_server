<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('total_price',10,2)->default(0);
            $table->decimal('userBalanceBefore',10,2)->default(0);
             $table->decimal('userBalanceAfter',10,2)->default(0);
            $table->enum('status',['pending','completed','processing','cancelled']);
            $table->enum('payment_method',[ 'shamCash ','paypal']);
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
