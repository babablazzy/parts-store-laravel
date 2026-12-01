<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The catalogue has no variants yet; product_variant_id is reserved for them.
     * variant_key (0 when there is no variant) makes the unique index work,
     * because NULLs never collide in a unique index.
     */
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Equals user_id only while the cart is active: guarantees one active cart per customer.
            $table->unsignedBigInteger('active_user_id')->nullable()->unique();
            // Random token kept in the guest's session (survives session ID regeneration on login).
            $table->string('session_id', 64)->nullable()->index();
            $table->char('currency', 3)->default('NGN');
            $table->string('status', 20)->default('active');
            $table->foreignId('merged_into_cart_id')->nullable()->constrained('carts')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('product_variant_id')->nullable();
            $table->unsignedBigInteger('variant_key')->default(0);
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'variant_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
