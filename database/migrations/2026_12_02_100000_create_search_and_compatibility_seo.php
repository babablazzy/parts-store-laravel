<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // What shoppers search for, aggregated per term (no user or IP is stored).
        Schema::create('search_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term', 100)->unique();
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('zero_result_searches')->default(0);
            $table->unsignedInteger('last_result_count')->default(0);
            $table->timestamp('last_searched_at')->nullable();
            $table->timestamps();

            $table->index(['zero_result_searches', 'last_searched_at']);
        });

        // Compatibility landing pages are addressed by a slug of brand + model.
        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->string('model_slug', 150)->nullable()->after('model_number')->index();
            $table->index('panel_model');
            $table->index('board_number');
        });

        DB::table('product_compatibilities')->orderBy('id')->each(function (object $row): void {
            DB::table('product_compatibilities')->where('id', $row->id)->update([
                'model_slug' => Str::slug(trim(($row->manufacturer ?? '').' '.$row->model_number)),
            ]);
        });

        // The analytics "purchase" event is sent once per order.
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('analytics_purchase_sent_at')->nullable()->after('stock_deducted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('analytics_purchase_sent_at');
        });

        Schema::table('product_compatibilities', function (Blueprint $table) {
            $table->dropIndex(['model_slug']);
            $table->dropIndex(['panel_model']);
            $table->dropIndex(['board_number']);
            $table->dropColumn('model_slug');
        });

        Schema::dropIfExists('search_terms');
    }
};
