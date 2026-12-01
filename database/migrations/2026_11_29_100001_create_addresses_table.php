<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * International address book. Regions are free text (not a fixed list of
     * Nigerian states) and countries are ISO 3166-1 alpha-2 codes.
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50);
            $table->string('recipient_name', 150);
            $table->string('phone', 30);
            $table->char('country_code', 2);
            $table->string('state', 100);
            $table->string('city', 100);
            $table->string('postal_code', 20)->nullable();
            $table->string('street_address', 255);
            $table->string('address_line_2', 255)->nullable();
            $table->string('type', 20)->default('residential');
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default_shipping']);
            $table->index(['user_id', 'is_default_billing']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
