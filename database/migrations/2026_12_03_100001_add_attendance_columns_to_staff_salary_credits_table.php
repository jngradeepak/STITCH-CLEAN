<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_salary_credits', function (Blueprint $table): void {
            $table->decimal('base_salary', 12, 2)->default(0)->after('salary_month');
            $table->unsignedTinyInteger('working_days')->default(30)->after('base_salary');
            $table->decimal('absent_days', 5, 2)->default(0)->after('working_days');
            $table->decimal('deduction_amount', 12, 2)->default(0)->after('absent_days');
        });

        DB::table('staff_salary_credits')
            ->where('base_salary', 0)
            ->update(['base_salary' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('staff_salary_credits', function (Blueprint $table): void {
            $table->dropColumn([
                'base_salary',
                'working_days',
                'absent_days',
                'deduction_amount',
            ]);
        });
    }
};
