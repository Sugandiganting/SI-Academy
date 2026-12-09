<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Http\Request;

/** Endpoint JSON untuk kolom pencarian (TomSelect) dan form pembayaran. */
class LookupController extends Controller
{
    public function students(Request $request)
    {
        $q = Student::with(['gradeLevel', 'guardian'])
            ->search($request->input('q'))
            ->when(! $request->boolean('all'), fn ($w) => $w->where('status', 'aktif'))
            ->orderBy('name')->limit(50)->get();

        return $q->map(fn ($s) => [
            'id' => $s->id,
            'text' => $s->name.($s->gradeLevel ? ' — '.$s->gradeLevel->code : ''),
            'sub' => trim(($s->nis ? 'NIS '.$s->nis.' · ' : '').($s->guardian?->name ? 'Ortu: '.$s->guardian->name : ''), ' ·'),
            'guardian_id' => $s->guardian_id,
        ]);
    }

    public function guardians(Request $request)
    {
        $term = $request->input('q');

        return Guardian::with('students')
            ->when($term, fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('father_name', 'like', "%{$term}%")
                ->orWhere('mother_name', 'like', "%{$term}%")
                ->orWhereHas('students', fn ($s) => $s->where('name', 'like', "%{$term}%")))
            ->orderBy('name')->limit(50)->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'text' => $g->name,
                'sub' => $g->students->pluck('name')->implode(', '),
            ]);
    }

    /** Item tagihan yang belum lunas untuk siswa (atau semua anak dari orang tua). */
    public function openItems(Request $request)
    {
        $studentIds = collect();
        if ($request->filled('guardian_id')) {
            $studentIds = Student::where('guardian_id', $request->integer('guardian_id'))->pluck('id');
        }
        if ($request->filled('student_id')) {
            $studentIds->push($request->integer('student_id'));
        }

        $invoices = Invoice::with(['items.feeType', 'student.gradeLevel', 'installments'])
            ->whereIn('student_id', $studentIds->unique())
            ->open()->orderBy('issue_date')->orderBy('id')->get();

        $rows = [];
        foreach ($invoices as $inv) {
            foreach ($inv->items as $item) {
                if ($item->outstanding <= 0) {
                    continue;
                }
                $rows[] = [
                    'invoice_item_id' => $item->id,
                    'invoice_id' => $inv->id,
                    'invoice_number' => $inv->number,
                    'invoice_title' => $inv->title,
                    'student_id' => $inv->student_id,
                    'student' => $inv->student->name.($inv->student->gradeLevel ? ' ('.$inv->student->gradeLevel->code.')' : ''),
                    'fee_type_id' => $item->fee_type_id,
                    'fee_type' => $item->feeType->name,
                    'description' => $item->description,
                    'service_date' => $item->service_date?->format('d/m/Y'),
                    'amount' => (int) $item->amount,
                    'paid' => (int) $item->paid_amount,
                    'outstanding' => $item->outstanding,
                    'due_date' => $inv->nextDueDate()?->format('d/m/Y'),
                    'overdue' => (bool) $inv->nextDueDate()?->isPast(),
                ];
            }
        }

        return response()->json($rows);
    }
}
