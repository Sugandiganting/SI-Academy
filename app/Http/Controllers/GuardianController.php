<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\Invoice;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->input('q');
        $guardians = Guardian::withCount('students')
            ->with('students.gradeLevel')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
                ->orWhereHas('students', fn ($s) => $s->where('name', 'like', "%{$term}%"))))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('guardians.index', compact('guardians'));
    }

    public function create()
    {
        return view('guardians.form', ['guardian' => new Guardian]);
    }

    public function store(Request $request)
    {
        $guardian = Guardian::create($this->validated($request));

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))->with('success', 'Orang tua berhasil ditambahkan.')->withInput(['guardian_id' => $guardian->id]);
        }

        return redirect()->route('guardians.show', $guardian)->with('success', 'Data orang tua berhasil disimpan.');
    }

    public function show(Guardian $guardian)
    {
        $guardian->load(['students.gradeLevel', 'reminders' => fn ($q) => $q->latest()->limit(10)]);
        $invoices = Invoice::with(['student', 'installments'])->whereIn('student_id', $guardian->students->pluck('id'))
            ->whereNull('voided_at')->latest('issue_date')->get();
        $payments = \App\Models\Payment::with('method')
            ->where(fn ($q) => $q->where('guardian_id', $guardian->id)
                ->orWhereIn('student_id', $guardian->students->pluck('id'))
                ->orWhereHas('lines', fn ($l) => $l->whereIn('student_id', $guardian->students->pluck('id'))))
            ->latest('payment_date')->limit(30)->get();

        return view('guardians.show', compact('guardian', 'invoices', 'payments'));
    }

    public function edit(Guardian $guardian)
    {
        return view('guardians.form', compact('guardian'));
    }

    public function update(Request $request, Guardian $guardian)
    {
        $guardian->update($this->validated($request));

        return redirect()->route('guardians.show', $guardian)->with('success', 'Data orang tua berhasil diperbarui.');
    }

    public function destroy(Guardian $guardian)
    {
        if ($guardian->students()->exists()) {
            return back()->with('error', 'Orang tua masih terhubung dengan siswa. Pindahkan siswa terlebih dahulu.');
        }
        $guardian->delete();

        return redirect()->route('guardians.index')->with('success', 'Data orang tua dihapus.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'relation' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone2' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
