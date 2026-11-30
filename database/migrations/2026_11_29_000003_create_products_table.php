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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->integer('boxes_count')->default(0);
            $table->integer('items_per_box')->default(1);
            $table->integer('quantity')->default(0);
            $table->decimal('cost_price', 16, 2)->default(0);
            $table->decimal('extra_expense', 16, 2)->default(0);
            $table->decimal('sale_price', 16, 2)->default(0);
            $table->smallInteger('status')->default(1)->index();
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
