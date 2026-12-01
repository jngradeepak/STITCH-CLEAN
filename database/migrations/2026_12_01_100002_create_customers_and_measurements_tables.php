<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 25);
            $table->string('alternate_phone', 25)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('total_orders')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'phone']);
        });

        Schema::create('measurement_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('garment_name');
            $table->string('category', 40)->default('tailoring');
            $table->json('fields_json');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('measurement_templates')->nullOnDelete();
            $table->string('profile_label')->default('Self');
            $table->json('measurements_json');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_measurements');
        Schema::dropIfExists('measurement_templates');
        Schema::dropIfExists('customers');
    }
};
