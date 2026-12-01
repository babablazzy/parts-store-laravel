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
        // Admin-editable settings. Secret values are stored encrypted.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Packaging and shipping eligibility for each product.
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('package_quantity')->default(1)->after('package_type');
            $table->boolean('is_fragile')->default(false)->after('package_quantity');
            $table->string('handling_notes', 255)->nullable()->after('is_fragile');
            $table->boolean('ships_internationally')->default(true)->after('handling_notes');
            $table->string('hs_code', 20)->nullable()->after('ships_internationally');
            $table->char('country_of_origin', 2)->nullable()->after('hs_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['package_quantity', 'is_fragile', 'handling_notes', 'ships_internationally', 'hs_code', 'country_of_origin']);
        });

        Schema::dropIfExists('settings');
    }
};
