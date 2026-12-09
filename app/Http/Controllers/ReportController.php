<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\BankAccount;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\ReportService;
use App\Support\Excel;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    protected function period(Request $request): array
    {
        $year = AcademicYear::active();
        $from = $request->input('from', ($year?->start_date ?? now()->startOfYear())->toDateString());
        $to = $request->input('to', ($year?->end_date ?? now()->endOfYear())->toDateString());

        return [$from, $to];
    }

    protected function monthLabels(array $months): array
    {
        return array_map(fn ($m) => tgl($m.'-01', 'M Y'), $months);
    }

    protected function pivotSheet(string $title, string $firstCol, array $pivot, array $months, array $heading): array
    {
        $rows = [];
        foreach ($pivot['rows'] as $label => $vals) {
            $rows[] = array_merge([$label], array_values($vals), [array_sum($vals)]);
        }
        $rows[] = array_merge(['TOTAL'], array_values($pivot['totals']), [$pivot['grand']]);

        return [
            'title' => $title, 'heading' => $heading,
            'headers' => array_merge([$firstCol], $this->monthLabels($months), ['Total']),
            'rows' => $rows, 'money' => range(1, count($months) + 1),
        ];
    }

    public function income(Request $request)
    {
        [$from, $to] = $this->period($request);
        $months = $this->reports->months($from, $to);
        $lines = $this->reports->incomeLines($from, $to);
        $byFee = $this->reports->pivot($lines, 'fee_type', $months, 'amount', 'fee_sort');
        $byMethod = $this->reports->pivot($lines, 'method', $months);

        if ($request->input('export') === 'xlsx') {
            $heading = [setting('school_name').' - Rekap Pemasukan per Bulan', 'Periode '.tgl($from).' s.d. '.tgl($to)];

            return Excel::download("rekap-pemasukan-{$from}-{$to}.xlsx", [
                $this->pivotSheet('Per Jenis Biaya', 'Jenis Biaya', $byFee, $months, $heading),
                $this->pivotSheet('Per Metode', 'Metode Bayar', $byMethod, $months, $heading),
            ]);
        }

        return view('reports.income', compact('from', 'to', 'months', 'byFee', 'byMethod'));
    }

    public function expenses(Request $request)
    {
        [$from, $to] = $this->period($request);
        $months = $this->reports->months($from, $to);
        $rows = $this->reports->expenseRows($from, $to);
        $byCat = $this->reports->pivot($rows, 'category', $months);
        $byMethod = $this->reports->pivot($rows, 'method', $months);

        if ($request->input('export') === 'xlsx') {
            $heading = [setting('school_name').' - Rekap Pengeluaran per Bulan', 'Periode '.tgl($from).' s.d. '.tgl($to)];

            return Excel::download("rekap-pengeluaran-{$from}-{$to}.xlsx", [
                $this->pivotSheet('Per Kategori', 'Kategori', $byCat, $months, $heading),
                $this->pivotSheet('Per Metode', 'Metode', $byMethod, $months, $heading),
            ]);
        }

        return view('reports.expenses', compact('from', 'to', 'months', 'byCat', 'byMethod'));
    }

    public function cashflow(Request $request)
    {
        [$from, $to] = $this->period($request);
        $months = $this->reports->months($from, $to);
        $income = $this->reports->pivot($this->reports->incomeLines($from, $to), 'fee_type', $months);
        $expense = $this->reports->pivot($this->reports->expenseRows($from, $to), 'category', $months);

        $rows = [];
        $cum = 0;
        foreach ($months as $m) {
            $net = $income['totals'][$m] - $expense['totals'][$m];
            $cum += $net;
            $rows[$m] = ['in' => $income['totals'][$m], 'out' => $expense['totals'][$m], 'net' => $net, 'cum' => $cum];
        }
        $accounts = BankAccount::orderBy('name')->get()->map(fn ($a) => ['name' => $a->label, 'balance' => $a->balance()]);

        if ($request->input('export') === 'xlsx') {
            return Excel::download("arus-kas-{$from}-{$to}.xlsx", [[
                'title' => 'Arus Kas',
                'heading' => [setting('school_name').' - Arus Kas', 'Periode '.tgl($from).' s.d. '.tgl($to)],
                'headers' => ['Bulan', 'Pemasukan', 'Pengeluaran', 'Selisih', 'Kumulatif'],
                'rows' => collect($rows)->map(fn ($r, $m) => [tgl($m.'-01', 'F Y'), $r['in'], $r['out'], $r['net'], $r['cum']])->values()->all(),
                'money' => [1, 2, 3, 4],
            ]]);
        }

        return view('reports.cashflow', compact('from', 'to', 'rows', 'income', 'expense', 'accounts'));
    }

    public function outstanding(Request $request)
    {
        $yearId = $request->input('year', AcademicYear::active()?->id);
        $invoices = Invoice::with(['student.gradeLevel', 'student.guardian', 'installments'])
            ->open()
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->when($request->filled('grade'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('grade_level_id', $request->integer('grade'))))
            ->when($request->filled('fee'), fn ($q) => $q->whereHas('items', fn ($i) => $i->where('fee_type_id', $request->integer('fee'))->whereColumn('paid_amount', '<', 'amount')))
            ->get();

        $students = $invoices->groupBy('student_id')->map(function ($invs) {
            $s = $invs->first()->student;

            return (object) [
                'student' => $s,
                'invoices' => $invs->count(),
                'total' => $invs->sum('total_amount'),
                'paid' => $invs->sum('paid_amount'),
                'outstanding' => $invs->sum('outstanding'),
                'overdue' => $invs->sum(fn ($i) => $i->overdueAmount()),
                'next_due' => $invs->map(fn ($i) => $i->nextDueDate())->filter()->sort()->first(),
            ];
        })
            ->when($request->boolean('overdue'), fn ($c) => $c->filter(fn ($r) => $r->overdue > 0))
            ->sortBy([fn ($a, $b) => ($a->student->gradeLevel?->sort_order ?? 999) <=> ($b->student->gradeLevel?->sort_order ?? 999), fn ($a, $b) => $a->student->name <=> $b->student->name])
            ->values();

        $byGrade = $students->groupBy(fn ($r) => $r->student->gradeLevel?->code ?? '-')
            ->map(fn ($g) => ['count' => $g->count(), 'outstanding' => $g->sum('outstanding'), 'overdue' => $g->sum('overdue')]);

        if ($request->input('export') === 'xlsx') {
            return Excel::download('tunggakan-'.now()->format('Ymd').'.xlsx', [[
                'title' => 'Tunggakan',
                'heading' => [setting('school_name').' - Laporan Sisa Tagihan / Tunggakan', 'Per '.tgl(now(), 'd F Y')],
                'headers' => ['Siswa', 'Kelas', 'Orang Tua', 'Telepon', 'Email', 'Jml Tagihan', 'Total Tagihan', 'Dibayar', 'Sisa', 'Lewat Jatuh Tempo', 'Jatuh Tempo Berikut'],
                'rows' => $students->map(fn ($r) => [
                    $r->student->name, $r->student->gradeLevel?->code, $r->student->guardian?->name, $r->student->guardian?->phone,
                    $r->student->guardian?->email, $r->invoices, $r->total, $r->paid, $r->outstanding, $r->overdue, $r->next_due?->format('Y-m-d'),
                ])->all(),
                'money' => [6, 7, 8, 9],
            ]]);
        }

        return view('reports.outstanding', [
            'students' => $students, 'page' => PerPage::paginate($students), 'byGrade' => $byGrade,
            'years' => AcademicYear::orderByDesc('start_date')->get(), 'yearId' => $yearId,
            'grades' => GradeLevel::ordered()->get(), 'fees' => FeeType::ordered()->get(),
        ]);
    }

    public function perStudent(Request $request)
    {
        [$from, $to] = $this->period($request);
        $fees = FeeType::ordered()->get();
        $paid = DB::table('payment_lines as l')->join('payments as p', 'p.id', '=', 'l.payment_id')
            ->whereNull('p.voided_at')->whereBetween('p.payment_date', [$from, $to])->whereNotNull('l.student_id')
            ->groupBy('l.student_id', 'l.fee_type_id')
            ->select('l.student_id', 'l.fee_type_id', DB::raw('SUM(l.amount) as total'))->get()
            ->groupBy('student_id');

        $students = Student::with('gradeLevel')
            ->when($request->filled('grade'), fn ($q) => $q->where('students.grade_level_id', $request->integer('grade')))
            ->when(! $request->boolean('all'), fn ($q) => $q->where(fn ($w) => $w->where('students.status', 'aktif')->orWhereIn('students.id', $paid->keys())))
            ->leftJoin('grade_levels', 'grade_levels.id', '=', 'students.grade_level_id')->select('students.*')
            ->orderBy('grade_levels.sort_order')->orderBy('students.name')->get();

        $usedFees = $fees->filter(fn ($f) => $paid->flatten()->contains('fee_type_id', $f->id));
        if ($usedFees->isEmpty()) {
            $usedFees = $fees->take(6);
        }

        $matrix = $students->map(function ($s) use ($paid, $usedFees) {
            $byFee = collect($paid[$s->id] ?? [])->pluck('total', 'fee_type_id');

            return (object) ['student' => $s, 'fees' => $usedFees->mapWithKeys(fn ($f) => [$f->id => (int) ($byFee[$f->id] ?? 0)]), 'total' => (int) $byFee->sum()];
        });

        if ($request->input('export') === 'xlsx') {
            return Excel::download("rekap-per-siswa-{$from}-{$to}.xlsx", [[
                'title' => 'Rekap per Siswa',
                'heading' => [setting('school_name').' - Rekap Pembayaran per Siswa', 'Periode '.tgl($from).' s.d. '.tgl($to)],
                'headers' => array_merge(['NIS', 'Siswa', 'Kelas'], $usedFees->pluck('name')->all(), ['Total Dibayar', 'Sisa Tagihan']),
                'rows' => $matrix->map(fn ($r) => array_merge([$r->student->nis, $r->student->name, $r->student->gradeLevel?->code],
                    $r->fees->values()->all(), [$r->total, $r->student->outstanding()]))->all(),
                'money' => range(3, 3 + $usedFees->count() + 1),
            ]]);
        }

        return view('reports.per-student', [
            'from' => $from, 'to' => $to, 'matrix' => $matrix, 'page' => PerPage::paginate($matrix), 'fees' => $usedFees,
            'grades' => GradeLevel::ordered()->get(),
        ]);
    }

    public function statement(Student $student)
    {
        $student->load(['gradeLevel', 'guardian']);
        $invoices = $student->invoices()->with(['items.feeType', 'installments', 'academicYear'])->whereNull('voided_at')->orderBy('issue_date')->get();
        $payments = Payment::with(['method', 'lines' => fn ($q) => $q->where('student_id', $student->id)->with('feeType')])
            ->valid()->whereHas('lines', fn ($l) => $l->where('student_id', $student->id))
            ->orderBy('payment_date')->get();

        return view('reports.statement', compact('student', 'invoices', 'payments'));
    }
}
