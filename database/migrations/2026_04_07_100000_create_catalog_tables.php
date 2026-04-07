<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->string('type', 64)->default('book')->index();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->json('allowed_buyer_types')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('catalog_product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('catalog_products')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('slug');
            $table->string('label');
            $table->string('variant_type', 64)->default('default');
            $table->string('status', 32)->default('active')->index();
            $table->string('price_currency', 8)->default('ZMW');
            $table->decimal('base_price_amount', 12, 2)->default(0);
            $table->string('fulfillment_mode', 64)->nullable();
            $table->text('fulfillment_description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['product_id', 'code']);
            $table->unique(['product_id', 'slug']);
        });

        Schema::create('catalog_events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_default')->default(false)->index();
            $table->string('timezone', 64)->default('UTC');
            $table->date('start_date')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('countdown_starts_at')->nullable();
            $table->string('date_label')->nullable();
            $table->string('time_label')->nullable();
            $table->string('venue_name')->nullable();
            $table->string('venue_address')->nullable();
            $table->string('location_label')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('sales_start_at')->nullable();
            $table->timestamp('sales_end_at')->nullable();
            $table->json('aliases')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('catalog_event_ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('catalog_events')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('label');
            $table->string('status', 32)->default('active')->index();
            $table->string('price_strategy', 32)->default('fixed');
            $table->string('fixed_price_currency', 8)->default('ZMW');
            $table->decimal('fixed_price_amount', 12, 2)->nullable();
            $table->text('delivery_description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['event_id', 'code']);
        });

        Schema::create('catalog_event_ticket_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('catalog_events')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('label');
            $table->string('public_label')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('standard_price_currency', 8)->default('ZMW');
            $table->decimal('standard_price_amount', 12, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['event_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_event_ticket_rounds');
        Schema::dropIfExists('catalog_event_ticket_types');
        Schema::dropIfExists('catalog_events');
        Schema::dropIfExists('catalog_product_variants');
        Schema::dropIfExists('catalog_products');
    }
};
