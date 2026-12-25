<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('status', 30)->index();
            $table->boolean('is_test');
            $table->string('temporary_id')->nullable();
            $table->string('username');
            $table->string('email');
            $table->string('country', 2);
            $table->string('plan')->nullable();
            $table->json('domains');
            $table->string('currency', 3);
            $table->decimal('estimated_total', 10, 2);
            $table->string('payment_method', 40);
            $table->integer('error_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
