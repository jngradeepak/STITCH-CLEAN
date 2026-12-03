<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_users', function (Blueprint $table): void {
            $table->decimal('monthly_salary', 12, 2)->default(0)->after('wage_type');
        });

        DB::table('company_users')
            ->whereIn('wage_type', ['fixed', 'mixed'])
            ->update(['wage_type' => 'monthly']);

        Schema::create('staff_salary_credits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('salary_month', 7);
            $table->decimal('amount', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('credited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('credited_at')->useCurrent();
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'salary_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salary_credits');

        Schema::table('company_users', function (Blueprint $table): void {
            $table->dropColumn('monthly_salary');
        });
    }
};
