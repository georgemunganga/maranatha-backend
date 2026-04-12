<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('portal_user_id')->nullable()->constrained('portal_users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->index();
            $table->string('phone');
            $table->string('program_interest')->nullable();
            $table->string('currency', 8)->default('ZMW');
            $table->decimal('amount', 12, 2)->default(20);
            $table->string('payment_status', 64)->default('Pending');
            $table->string('payment_method', 64);
            $table->string('source', 32)->default('online');
            $table->text('notes')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
