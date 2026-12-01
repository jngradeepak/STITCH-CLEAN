<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('measurement_templates', function (Blueprint $table): void {
            $table->string('unit', 10)->default('in')->after('fields_json');
        });

        Schema::table('customer_measurements', function (Blueprint $table): void {
            $table->string('unit', 10)->default('in')->after('measurements_json');
            $table->json('reference_photos_json')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('customer_measurements', function (Blueprint $table): void {
            $table->dropColumn(['unit', 'reference_photos_json']);
        });

        Schema::table('measurement_templates', function (Blueprint $table): void {
            $table->dropColumn('unit');
        });
    }
};
