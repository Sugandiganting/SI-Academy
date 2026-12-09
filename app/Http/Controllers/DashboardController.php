<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports)
    {
        $year = AcademicYear::active();
        $from = $year?->start_date ?? now()->startOfYear();
        $to = $year?->end_date ?? now()->endOfYear();
        $months = $reports->months($from, $to);

        $income = $reports->pivot($reports->incomeLines($from, $to), 'fee_type', $months);
        $expense = $reports->pivot($reports->expenseRows($from, $to), 'category', $months);

        $byFee = collect($income['rows'])->map(fn ($v) => array_sum($v))->sortDesc();

        $studentsByGrade = GradeLevel::ordered()->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])->get()
            ->filter(fn ($g) => $g->students_count > 0);

        $topOutstanding = Invoice::open()
            ->selectRaw('student_id, SUM(total_amount - paid_amount) as sisa')
            ->groupBy('student_id')->orderByDesc('sisa')->limit(8)
            ->with(['student.gradeLevel', 'student.guardian'])->get();

        return view('dashboard', [
            'year' => $year,
            'summary' => $reports->summary($year?->id),
            'activeStudents' => Student::active()->count(),
            'months' => $months,
            'income' => $income,
            'expense' => $expense,
            'byFee' => $byFee,
            'studentsByGrade' => $studentsByGrade,
            'recentPayments' => Payment::with(['student', 'guardian', 'method'])->latest('id')->limit(8)->get(),
            'topOutstanding' => $topOutstanding,
            'overdueCount' => Invoice::open()->whereNotNull('due_date')->whereDate('due_date', '<', now())->count(),
        ]);
    }
}
