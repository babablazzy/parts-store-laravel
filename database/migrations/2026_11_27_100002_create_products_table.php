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
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 64)->unique();
            $table->string('mpn', 100)->nullable()->index();
            $table->string('product_type', 100)->index();
            $table->string('short_description', 500)->nullable();
            $table->longText('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('NGN');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->string('condition', 20)->default('new');
            $table->text('warranty_information')->nullable();
            $table->decimal('weight', 8, 3)->nullable()->comment('Kilograms');
            $table->decimal('length', 8, 2)->nullable()->comment('Centimetres');
            $table->decimal('width', 8, 2)->nullable()->comment('Centimetres');
            $table->decimal('height', 8, 2)->nullable()->comment('Centimetres');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['status', 'is_featured']);
            $table->index(['status', 'price']);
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
