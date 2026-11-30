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
        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('model_name');
            $table->integer('items_per_box')->default(1);
            $table->integer('boxes_count');
            $table->integer('total_quantity');
            $table->decimal('cost_price', 16, 2);
            $table->decimal('sale_price', 16, 2);
            $table->decimal('total_cost', 16, 2);
            $table->decimal('paid_amount', 16, 2)->default(0);
            $table->date('received_date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_receipts');
    }
};
