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
        Schema::create('warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('items_per_box')->default(1);
            $table->integer('initial_boxes')->default(0);
            $table->integer('remaining_boxes')->default(0);
            $table->integer('initial_quantity')->default(0);
            $table->integer('remaining_quantity')->default(0);
            $table->decimal('cost_price', 16, 2)->default(0);
            $table->decimal('sale_price', 16, 2)->default(0);
            $table->date('received_date')->index();
            $table->smallInteger('status')->default(1)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_items');
    }
};
