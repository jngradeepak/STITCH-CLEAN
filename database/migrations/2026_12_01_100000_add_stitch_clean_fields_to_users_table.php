<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 25)->nullable()->after('email')->index();
            $table->string('role_type', 40)->default('shop_owner')->after('password')->index();
            $table->string('status', 20)->default('active')->after('role_type');
            $table->unsignedBigInteger('current_company_id')->nullable()->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'role_type', 'status', 'current_company_id']);
        });
    }
};
