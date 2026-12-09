<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\PaymentLine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi laporan. Pengelompokan per bulan dilakukan di PHP agar
 * sama hasilnya di SQLite maupun MySQL.
 */
class ReportService
{
    /** Daftar bulan (Y-m) dari $from s.d. $to. */
    public function months($from, $to): array
    {
        $start = Carbon::parse($from)->startOfMonth();
        $end = Carbon::parse($to)->startOfMonth();
        $out = [];
        while ($start->lte($end)) {
            $out[] = $start->format('Y-m');
            $start->addMonth();
        }

        return $out;
    }

    /** Baris pemasukan (payment lines) yang sah dalam rentang tanggal. */
    public function incomeLines($from, $to): Collection
    {
        return DB::table('payment_lines as l')
            ->join('payments as p', 'p.id', '=', 'l.payment_id')
            ->leftJoin('fee_types as f', 'f.id', '=', 'l.fee_type_id')
            ->leftJoin('payment_methods as m', 'm.id', '=', 'p.payment_method_id')
            ->whereNull('p.voided_at')
            ->whereBetween('p.payment_date', [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()])
            ->select('p.payment_date', 'l.amount', 'l.fee_type_id', 'f.name as fee_type', 'f.sort_order as fee_sort',
                'p.payment_method_id', 'm.name as method', 'l.student_id', 'p.id as payment_id')
            ->get()
            ->map(function ($r) {
                $r->month = substr((string) $r->payment_date, 0, 7);

                return $r;
            });
    }

    public function expenseRows($from, $to): Collection
    {
        return DB::table('expenses as e')
            ->leftJoin('expense_categories as c', 'c.id', '=', 'e.expense_category_id')
            ->leftJoin('payment_methods as m', 'm.id', '=', 'e.payment_method_id')
            ->whereNull('e.voided_at')
            ->whereBetween('e.expense_date', [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()])
            ->select('e.expense_date', 'e.amount', 'e.expense_category_id', 'c.name as category', 'm.name as method')
            ->get()
            ->map(function ($r) {
                $r->month = substr((string) $r->expense_date, 0, 7);

                return $r;
            });
    }

    /**
     * Matriks [label => [bulan => total]] + total per kolom.
     */
    public function pivot(Collection $rows, string $labelKey, array $months, string $amountKey = 'amount', ?string $sortKey = null): array
    {
        $matrix = [];
        $order = [];
        foreach ($rows as $r) {
            $label = $r->$labelKey ?? '(Tanpa keterangan)';
            $matrix[$label] ??= array_fill_keys($months, 0);
            if (array_key_exists($r->month, $matrix[$label])) {
                $matrix[$label][$r->month] += (int) $r->$amountKey;
            }
            $order[$label] = $sortKey ? ($r->$sortKey ?? 999) : $label;
        }
        uksort($matrix, fn ($a, $b) => [$order[$a], $a] <=> [$order[$b], $b]);

        $colTotals = array_fill_keys($months, 0);
        foreach ($matrix as $vals) {
            foreach ($vals as $m => $v) {
                $colTotals[$m] += $v;
            }
        }

        return ['rows' => $matrix, 'totals' => $colTotals, 'grand' => array_sum($colTotals)];
    }

    /** Ringkasan untuk dashboard. */
    public function summary(?int $academicYearId): array
    {
        $inv = Invoice::query()->whereNull('voided_at')
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId));

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        return [
            'billed' => (int) (clone $inv)->sum('total_amount'),
            'paid' => (int) (clone $inv)->sum('paid_amount'),
            'outstanding' => (int) (clone $inv)->sum(DB::raw('total_amount - paid_amount')),
            'income_month' => (int) PaymentLine::whereHas('payment', fn ($q) => $q->whereNull('voided_at')
                ->whereBetween('payment_date', [$monthStart, $monthEnd]))->sum('amount'),
            'expense_month' => (int) Expense::valid()->whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount'),
        ];
    }
}
