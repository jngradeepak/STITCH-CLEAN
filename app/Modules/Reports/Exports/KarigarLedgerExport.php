<?php

namespace App\Modules\Reports\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class KarigarLedgerExport implements FromArray, WithHeadings
{
    /**
     * @param  Collection<int, array<string, mixed>>  $ledger
     */
    public function __construct(
        private readonly Collection $ledger,
    ) {}

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['Worker Name', 'Mobile', 'Role', 'Wage Mode', 'Monthly Salary', 'Pending Tasks', 'Completed Pieces', 'Earned Wages', 'Paid Amount', 'Last Paid Date', 'Net Payable'];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->ledger->map(fn (array $row): array => [
            $row['name'],
            $row['phone'] ?? '',
            $row['role_name'],
            $row['wage_label'] ?? ($row['wage_type'] === 'piece_rate' ? 'Per Piece' : 'Monthly'),
            $row['monthly_salary'] ?? 0,
            $row['pending_tasks'],
            $row['completed_pieces'],
            $row['earned_wages'],
            $row['paid_amount'],
            $row['last_paid_at'] ?? ($row['last_credit_month'] ?? ''),
            $row['net_payable'],
        ])->values()->all();
    }
}
