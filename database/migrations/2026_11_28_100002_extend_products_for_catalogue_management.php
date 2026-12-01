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
     *
     * Replaces the Phase 1 free-text product_type column with a foreign key to
     * product_types (backfilling a type for every existing value) and adds the
     * pricing, inventory, warranty, shipping and SEO fields used by the admin.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_type_id')->nullable()->after('brand_id')->constrained()->restrictOnDelete();
            $table->decimal('cost_price', 12, 2)->nullable()->after('price');
            $table->decimal('sale_price', 12, 2)->nullable()->after('cost_price');
            $table->unsignedInteger('low_stock_threshold')->nullable()->after('stock_quantity');
            $table->boolean('allow_backorders')->default(false)->after('low_stock_threshold');
            $table->string('package_type', 100)->nullable()->after('height');
            $table->unsignedSmallInteger('warranty_months')->nullable()->after('condition');
            $table->string('seo_title')->nullable()->after('is_featured');
            $table->string('meta_description', 320)->nullable()->after('seo_title');
            $table->string('canonical_url', 2048)->nullable()->after('meta_description');
            $table->timestamp('published_at')->nullable()->after('status');
        });

        $now = now();

        foreach (DB::table('products')->distinct()->pluck('product_type') as $position => $typeSlug) {
            $typeId = DB::table('product_types')->insertGetId([
                'name' => Str::headline($typeSlug),
                'slug' => $typeSlug,
                'status' => 'active',
                'sort_order' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('products')->where('product_type', $typeSlug)->update(['product_type_id' => $typeId]);
        }

        DB::table('products')->where('status', 'active')->update(['published_at' => DB::raw('created_at')]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['product_type']);
            $table->dropColumn('product_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type', 100)->default('')->index();
        });

        DB::table('products')->orderBy('id')->each(function (object $product): void {
            $slug = DB::table('product_types')->where('id', $product->product_type_id)->value('slug');
            DB::table('products')->where('id', $product->id)->update(['product_type' => $slug ?? '']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_type_id');
            $table->dropColumn([
                'cost_price', 'sale_price', 'low_stock_threshold', 'allow_backorders', 'package_type',
                'warranty_months', 'seo_title', 'meta_description', 'canonical_url', 'published_at',
            ]);
        });
    }
};
