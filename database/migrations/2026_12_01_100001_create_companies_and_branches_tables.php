<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->string('phone', 25)->nullable();
            $table->text('address')->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('tax_mode', 20)->default('non_gst');
            $table->string('timezone', 60)->default('Asia/Kolkata');
            $table->string('currency', 10)->default('INR');
            $table->string('invoice_prefix', 20)->default('ORD');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('phone', 25)->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('company_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_name', 50)->default('counter_staff');
            $table->string('wage_type', 20)->default('fixed');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
    }
};
