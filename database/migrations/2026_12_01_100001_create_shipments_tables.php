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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('provider', 30);
            $table->string('provider_shipment_id', 100)->nullable();
            $table->string('waybill_number', 100)->nullable();
            $table->string('service_name', 150)->nullable();
            $table->decimal('shipping_cost', 14, 2)->nullable();
            $table->char('currency', 3)->default('NGN');
            $table->string('status', 30);
            $table->json('origin')->nullable();
            $table->json('destination')->nullable();
            $table->json('package')->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->date('estimated_delivery_date')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_tracked_at')->nullable();
            $table->timestamp('next_tracking_at')->nullable();
            $table->timestamp('customer_notified_status_at')->nullable();
            $table->string('customer_notified_status', 30)->nullable();
            $table->timestamps();

            $table->unique(['provider', 'waybill_number']);
            $table->index(['status', 'next_tracking_at']);
        });

        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 255);
            $table->unsignedInteger('quantity');
            $table->decimal('declared_value', 14, 2)->default(0);
            $table->string('hs_code', 20)->nullable();
            $table->char('country_of_origin', 2)->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('provider_status', 150)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('location', 255)->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->string('fingerprint', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['shipment_id', 'fingerprint']);
        });

        // Outbound carrier API calls, kept for troubleshooting. Payloads are redacted before storage.
        Schema::create('shipping_provider_requests', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('operation', 50);
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 10);
            $table->string('endpoint', 255);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->boolean('successful')->default(false);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('provider_request_id', 100)->nullable();
            $table->json('request_summary')->nullable();
            $table->json('response_summary')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['provider', 'operation', 'created_at']);
        });

        Schema::create('shipping_rate_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('service_code', 100);
            $table->string('service_name', 150);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('NGN');
            $table->boolean('is_live')->default(false);
            $table->string('provider_quote_reference', 100)->nullable();
            $table->json('request')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_rate_quotes');
        Schema::dropIfExists('shipping_provider_requests');
        Schema::dropIfExists('shipment_tracking_events');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
