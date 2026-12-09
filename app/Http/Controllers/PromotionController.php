<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassHistory;
use App\Models\GradeLevel;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Kenaikan kelas / kelulusan massal dengan pilihan siswa (checkbox). */
class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $grades = GradeLevel::ordered()->where('is_active', true)
            ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])->get();
        $from = $grades->firstWhere('id', $request->integer('from')) ?? $grades->firstWhere('students_count', '>', 0);
        $students = $from ? Student::with('guardian')->active()->where('grade_level_id', $from->id)->orderBy('name')->get() : collect();
        $next = $from?->next();
        $years = AcademicYear::orderByDesc('start_date')->get();
        $active = AcademicYear::active();
        $targetYear = $years->first(fn ($y) => $active && $y->start_date->gt($active->start_date)) ?? $active;

        return view('promotion.index', compact('grades', 'from', 'students', 'next', 'years', 'targetYear'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_grade_id' => ['required', 'exists:grade_levels,id'],
            'action' => ['required', 'in:naik,pindah_kelas,lulus,tamat,tinggal'],
            'to_grade_id' => ['nullable', 'required_if:action,naik,pindah_kelas', 'exists:grade_levels,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'action_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'students' => ['required', 'array', 'min:1'],
            'students.*' => ['integer', 'exists:students,id'],
        ], ['students.required' => 'Centang minimal satu siswa.', 'to_grade_id.required_if' => 'Pilih kelas tujuan.']);

        $count = 0;
        DB::transaction(function () use ($data, &$count) {
            $students = Student::whereIn('id', $data['students'])->where('grade_level_id', $data['from_grade_id'])->get();
            foreach ($students as $s) {
                $to = in_array($data['action'], ['naik', 'pindah_kelas']) ? (int) $data['to_grade_id'] : (int) $data['from_grade_id'];
                ClassHistory::create([
                    'student_id' => $s->id,
                    'academic_year_id' => $data['academic_year_id'] ?? null,
                    'from_grade_level_id' => $data['from_grade_id'],
                    'to_grade_level_id' => in_array($data['action'], ['lulus', 'tamat']) ? null : $to,
                    'action' => $data['action'],
                    'action_date' => $data['action_date'],
                    'notes' => $data['notes'] ?? null,
                    'user_id' => auth()->id(),
                ]);
                if (in_array($data['action'], ['lulus', 'tamat'])) {
                    $s->update(['status' => $data['action'], 'status_date' => $data['action_date'], 'status_note' => $data['notes'] ?? null]);
                } else {
                    $s->update(['grade_level_id' => $to]);
                }
                $count++;
            }
        });

        $label = ClassHistory::ACTIONS[$data['action']];

        return redirect()->route('promotion.index', ['from' => $data['from_grade_id']])
            ->with('success', "{$count} siswa diproses: {$label}.");
    }
}
