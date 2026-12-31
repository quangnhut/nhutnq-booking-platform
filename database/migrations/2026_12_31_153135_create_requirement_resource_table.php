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
        Schema::create('requirement_resource', function (Blueprint $table) {
            $table->foreignId('requirement_id')->constrained('service_requirements')->cascadeOnDelete();
            $table->foreignUlid('resource_id')->index()->constrained()->cascadeOnDelete();

            $table->primary(['requirement_id', 'resource_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requirement_resource');
    }
};
