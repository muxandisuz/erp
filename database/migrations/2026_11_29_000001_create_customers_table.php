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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('extra_phone')->nullable();
            $table->string('region')->index();
            $table->string('district')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_sales', 16, 2)->default(0);
            $table->decimal('total_paid', 16, 2)->default(0);
            $table->decimal('total_debt', 16, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
