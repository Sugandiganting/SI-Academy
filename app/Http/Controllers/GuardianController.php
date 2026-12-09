<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->input('q');
        $guardians = Guardian::withCount('students')
            ->with('students.gradeLevel')
            ->when($term, fn ($q) => $q->where(function ($w) use ($term) {
                foreach (['name', 'phone', 'phone2', 'email', 'father_name', 'father_phone', 'father_email', 'mother_name', 'mother_phone', 'mother_email'] as $col) {
                    $w->orWhere($col, 'like', "%{$term}%");
                }
                $w->orWhereHas('students', fn ($s) => $s->where('name', 'like', "%{$term}%")->orWhere('nickname', 'like', "%{$term}%"));
            }))
            ->orderBy('name')->paginate(per_page(25))->withQueryString();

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
        $payments = Payment::with('method')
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
        $parent = [];
        foreach (['father', 'mother'] as $p) {
            $parent += [
                "{$p}_name" => ['nullable', 'string', 'max:255'],
                "{$p}_phone" => ['nullable', 'string', 'max:30'],
                "{$p}_email" => ['nullable', 'email', 'max:255'],
                "{$p}_occupation" => ['nullable', 'string', 'max:255'],
                "{$p}_nik" => ['nullable', 'string', 'max:30'],
                "{$p}_education" => ['nullable', 'string', 'max:30'],
                "{$p}_birth_year" => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            ];
        }

        return $request->validate($parent + [
            'name' => ['required', 'string', 'max:255'],
            'relation' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone2' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ], [], [
            'name' => 'nama kontak tagihan', 'father_email' => 'email ayah', 'mother_email' => 'email ibu',
            'father_birth_year' => 'tahun lahir ayah', 'mother_birth_year' => 'tahun lahir ibu',
        ]);
    }
}
