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
        return ['Worker Name', 'Mobile', 'Role', 'Pending Tasks', 'Completed Pieces', 'Earned Wages', 'Paid Amount', 'Net Payable'];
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
            $row['pending_tasks'],
            $row['completed_pieces'],
            $row['earned_wages'],
            $row['paid_amount'],
            $row['net_payable'],
        ])->values()->all();
    }
}
