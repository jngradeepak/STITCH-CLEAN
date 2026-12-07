<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('phone_country_code', 10)->nullable()->after('phone');
            $table->string('country_code', 5)->nullable()->after('address');
            $table->string('tax_label', 30)->default('GST')->after('tax_mode');
            $table->string('tax_id_label', 30)->default('GSTIN')->after('tax_label');
            $table->decimal('default_tax_rate', 5, 2)->default(5.00)->after('tax_id_label');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn([
                'phone_country_code',
                'country_code',
                'tax_label',
                'tax_id_label',
                'default_tax_rate',
            ]);
        });
    }
};
