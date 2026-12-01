<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Manual shipping: zones are matched by country (and optionally region);
     * each delivery method belongs to one zone and carries its own pricing.
     * GIG Logistics will plug in behind the same ShippingRateProvider in Phase 5.
     */
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_zone_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            // NULL country matches every country ("rest of the world").
            $table->char('country_code', 2)->nullable();
            // NULL region matches the whole country.
            $table->string('region', 100)->nullable();
            $table->timestamps();

            $table->index(['country_code', 'region']);
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('type', 30)->default('flat_rate');
            $table->string('description', 255)->nullable();
            $table->string('delivery_estimate', 100)->nullable();
            $table->decimal('base_rate', 12, 2)->default(0);
            $table->decimal('per_kg_rate', 12, 2)->default(0);
            $table->decimal('free_shipping_threshold', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('shipping_zone_rules');
        Schema::dropIfExists('shipping_zones');
    }
};
