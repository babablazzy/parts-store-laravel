<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "disk:reference" of the uploaded image (Cloudinary public ID or local path),
     * so a replaced or removed image can be deleted from storage.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('image_reference')->nullable()->after('image');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->string('logo_reference')->nullable()->after('logo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('image_reference'));
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn('logo_reference'));
    }
};
