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
        Schema::create('product_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('manufacturer', 100)->nullable();
            $table->string('equipment_type', 100)->nullable();
            $table->string('model_number', 100);
            $table->string('panel_model', 100)->nullable();
            $table->string('chassis_number', 100)->nullable();
            $table->string('board_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('model_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_compatibilities');
    }
};
