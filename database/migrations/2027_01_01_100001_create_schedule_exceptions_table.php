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
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('business_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUlid('location_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('resource_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type');
            $table->string('name')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestampsTz();

            // A location is closed once per date; rows for a resource have no location.
            $table->unique(['location_id', 'date']);
            $table->index(['resource_id', 'date']);
        });

        // Locations close for whole days; resources open for extra hours. 00:00 is the end of the day.
        DB::statement(
            "ALTER TABLE schedule_exceptions ADD CONSTRAINT schedule_exceptions_closed_or_open CHECK (
                (type = 'closed' AND location_id IS NOT NULL AND resource_id IS NULL
                    AND start_time IS NULL AND end_time IS NULL)
                OR (type = 'open' AND location_id IS NULL AND resource_id IS NOT NULL
                    AND start_time IS NOT NULL AND end_time IS NOT NULL
                    AND (end_time > start_time OR end_time = '00:00'))
             )"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
