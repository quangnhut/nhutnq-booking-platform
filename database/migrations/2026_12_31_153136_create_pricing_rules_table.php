<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('business_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUlid('service_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->foreignUlid('resource_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->jsonb('weekdays');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedBigInteger('price');
            $table->integer('priority')->default(0);
            $table->timestampsTz();
        });

        DB::statement(
            'ALTER TABLE pricing_rules ADD CONSTRAINT pricing_rules_has_target
             CHECK (service_id IS NOT NULL OR resource_id IS NOT NULL)'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
