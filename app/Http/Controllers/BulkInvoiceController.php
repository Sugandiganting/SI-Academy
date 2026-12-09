<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\Student;
use App\Services\BillingService;
use Illuminate\Http\Request;

/** Tagihan massal: mis. catering harian, ekskul, excursion untuk banyak siswa sekaligus. */
class BulkInvoiceController extends Controller
{
    public function create()
    {
        $students = Student::with('gradeLevel')->active()
            ->leftJoin('grade_levels', 'grade_levels.id', '=', 'students.grade_level_id')
            ->select('students.*')->orderBy('grade_levels.sort_order')->orderBy('students.name')->get()
            ->map(fn ($s) => [
                'id' => $s->id, 'name' => $s->name, 'nickname' => $s->nickname,
                'grade_id' => $s->grade_level_id, 'grade' => $s->gradeLevel?->code ?? '-',
            ]);

        return view('invoices.bulk', [
            'students' => $students,
            'grades' => GradeLevel::ordered()->where('is_active', true)->get(['id', 'code', 'name']),
            'fees' => FeeType::ordered()->where('is_active', true)->get(['id', 'name', 'default_amount']),
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'activeYear' => AcademicYear::active(),
        ]);
    }

    public function store(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'fee_type_id' => ['required', 'exists:fee_types,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'service_date' => ['nullable', 'date'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'mode' => ['required', 'in:append,new'],
            'rows' => ['required', 'array'],
        ], ['rows.required' => 'Pilih minimal satu siswa.'], ['fee_type_id' => 'jenis biaya']);

        $rows = collect($request->input('rows', []))
            ->filter(fn ($r) => ! empty($r['selected']))
            ->map(fn ($r) => [
                'student_id' => (int) $r['student_id'],
                'quantity' => (float) ($r['quantity'] ?? 1) ?: 1,
                'unit_price' => parse_money($r['unit_price'] ?? 0),
                'discount_percent' => (float) ($r['discount_percent'] ?? 0),
            ])
            ->filter(fn ($r) => $r['unit_price'] > 0)
            ->values()->all();

        if (! $rows) {
            return back()->withInput()->with('error', 'Tidak ada siswa terpilih dengan nominal lebih dari 0.');
        }

        $result = $billing->bulk($data, $rows, $data['mode']);

        return redirect()->route('invoices.index', ['q' => $data['title']])
            ->with('success', "Tagihan massal tersimpan: {$result['created']} tagihan baru, {$result['appended']} ditambahkan ke tagihan yang sudah ada.");
    }
}
