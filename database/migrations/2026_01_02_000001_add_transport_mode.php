<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            $table->string('transport_mode', 10)->default('SEA')->after('code')->index();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->string('transport_mode', 10)->default('SEA')->after('shipment_number')->index();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex(['transport_mode']);
            $table->dropColumn('transport_mode');
        });
        Schema::table('carriers', function (Blueprint $table) {
            $table->dropIndex(['transport_mode']);
            $table->dropColumn('transport_mode');
        });
    }
};
