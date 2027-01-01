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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('resource_id')->index()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestampsTz();
        });

        // An end of 00:00 is the end of the day.
        DB::statement(
            "ALTER TABLE schedules
             ADD CONSTRAINT schedules_weekday_is_iso CHECK (weekday BETWEEN 1 AND 7),
             ADD CONSTRAINT schedules_ends_after_start CHECK (end_time > start_time OR end_time = '00:00'),
             ADD CONSTRAINT schedules_dates_in_order CHECK (effective_until >= effective_from)"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
