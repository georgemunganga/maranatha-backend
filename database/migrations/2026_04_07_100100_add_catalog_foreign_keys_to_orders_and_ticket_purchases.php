<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('portal_user_id')->constrained('catalog_products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->after('product_id')->constrained('catalog_product_variants')->nullOnDelete();
        });

        Schema::table('ticket_purchases', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('portal_user_id')->constrained('catalog_events')->nullOnDelete();
            $table->foreignId('event_ticket_type_id')->nullable()->after('event_id')->constrained('catalog_event_ticket_types')->nullOnDelete();
            $table->foreignId('event_ticket_round_id')->nullable()->after('event_ticket_type_id')->constrained('catalog_event_ticket_rounds')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_purchases', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropForeign(['event_ticket_type_id']);
            $table->dropForeign(['event_ticket_round_id']);
            $table->dropColumn(['event_id', 'event_ticket_type_id', 'event_ticket_round_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['product_variant_id']);
            $table->dropColumn(['product_id', 'product_variant_id']);
        });
    }
};
