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
        Schema::table('pricing_rules', function (Blueprint $table) {
            $table->char('currency', 3)->nullable();
        });

        DB::statement(
            'UPDATE pricing_rules SET currency = businesses.currency
             FROM businesses WHERE businesses.id = pricing_rules.business_id'
        );

        Schema::table('pricing_rules', function (Blueprint $table) {
            $table->char('currency', 3)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pricing_rules', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
