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
        Schema::table('product_specifications', function (Blueprint $table) {
            $table->foreignId('product_type_specification_id')->nullable()->after('product_id')
                ->constrained()->nullOnDelete();
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->string('disk', 20)->default('url')->after('product_id');
            $table->string('path')->nullable()->after('url');
            $table->string('resource_type', 20)->default('image')->after('cloudinary_public_id');
            $table->unsignedInteger('width')->nullable()->after('resource_type');
            $table->unsignedInteger('height')->nullable()->after('width');
            $table->string('format', 10)->nullable()->after('height');
            $table->unsignedInteger('bytes')->nullable()->after('format');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('seo_title')->nullable()->after('image');
            $table->string('meta_description', 320)->nullable()->after('seo_title');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->string('seo_title')->nullable()->after('logo');
            $table->string('meta_description', 320)->nullable()->after('seo_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn(['seo_title', 'meta_description']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['seo_title', 'meta_description']));
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn(['disk', 'path', 'resource_type', 'width', 'height', 'format', 'bytes']));
        Schema::table('product_specifications', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_type_specification_id'));
    }
};
