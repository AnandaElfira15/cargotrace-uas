<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('scenario_group', 12)->default('GROUP_B')->after('shipment_number')->index();
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->string('country_code', 2)->nullable()->after('country')->index();
            $table->string('continent', 32)->nullable()->after('country_code')->index();
            $table->string('timezone', 64)->nullable()->after('continent');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn(['country_code', 'continent', 'timezone']);
        });
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('scenario_group');
        });
    }
};
