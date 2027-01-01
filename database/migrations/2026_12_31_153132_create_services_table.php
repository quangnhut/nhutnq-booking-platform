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
        Schema::create('services', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('business_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('buffer_before')->default(0);
            $table->unsignedInteger('buffer_after')->default(0);
            $table->unsignedInteger('slot_interval_minutes');
            $table->unsignedBigInteger('price');
            $table->char('currency', 3);
            $table->string('deposit_type');
            $table->unsignedBigInteger('deposit_value')->default(0);
            // Null means the business booking rules apply.
            $table->unsignedInteger('min_notice_minutes')->nullable();
            $table->unsignedInteger('max_advance_days')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
