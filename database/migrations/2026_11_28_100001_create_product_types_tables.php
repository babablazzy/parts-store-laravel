<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Product types own the specification field definitions. Each product's
     * values stay in the existing product_specifications table (Phase 1),
     * which gains a link to the field definition in a later migration.
     */
    public function up(): void
    {
        Schema::create('product_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_type_specifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_type_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('label');
            $table->string('field_type', 30);
            $table->string('unit', 30)->nullable();
            $table->string('group', 100)->default('General');
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['product_type_id', 'name']);
            $table->index(['product_type_id', 'status', 'sort_order'], 'type_specs_type_status_sort_index');
        });

        Schema::create('product_specification_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_type_specification_id')->constrained(indexName: 'spec_options_spec_id_foreign')->cascadeOnDelete();
            $table->string('value');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_type_specification_id', 'value'], 'spec_options_unique_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_specification_options');
        Schema::dropIfExists('product_type_specifications');
        Schema::dropIfExists('product_types');
    }
};
