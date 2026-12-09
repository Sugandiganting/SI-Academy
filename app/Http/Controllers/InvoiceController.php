<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\BillingService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request)
    {
        $query = Invoice::with(['student.gradeLevel', 'academicYear', 'installments'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = $request->input('q');
                $q->where(fn ($w) => $w->where('number', 'like', "%{$t}%")->orWhere('title', 'like', "%{$t}%")
                    ->orWhereHas('student', fn ($s) => $s->search($t)));
            })
            ->when($request->filled('status'), fn ($q) => $request->input('status') === 'belum_lunas'
                ? $q->open() : $q->where('status', $request->input('status')))
            ->when($request->filled('year'), fn ($q) => $q->where('academic_year_id', $request->integer('year')))
            ->when($request->filled('grade'), fn ($q) => $q->where('grade_level_id', $request->integer('grade')))
            ->when($request->filled('fee'), fn ($q) => $q->whereHas('items', fn ($i) => $i->where('fee_type_id', $request->integer('fee'))))
            ->when($request->boolean('overdue'), fn ($q) => $q->open()->whereDate('due_date', '<', now()));

        $totals = (clone $query)->whereNull('voided_at')
            ->selectRaw('COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(paid_amount),0) as paid')->first();

        return view('invoices.index', [
            'invoices' => $query->latest('issue_date')->latest('id')->paginate(per_page(25))->withQueryString(),
            'totals' => $totals,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'grades' => GradeLevel::ordered()->get(),
            'fees' => FeeType::ordered()->get(),
        ]);
    }

    public function create(Request $request)
    {
        $invoice = new Invoice([
            'issue_date' => now(),
            'academic_year_id' => AcademicYear::active()?->id,
            'student_id' => $request->integer('student_id') ?: null,
            'title' => 'Biaya Sekolah '.(AcademicYear::active()?->name ?? now()->year),
        ]);

        return view('invoices.form', $this->formData($invoice));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $invoice = $this->billing->create($data, $request->input('items', []), $request->boolean('use_installments') ? $request->input('installments', []) : []);

        return redirect()->route('invoices.show', $invoice)->with('success', "Tagihan {$invoice->number} berhasil dibuat.");
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['student.guardian', 'student.gradeLevel', 'academicYear', 'gradeLevel', 'items.feeType', 'installments', 'creator',
            'paymentLines.payment.method']);
        $payments = $invoice->paymentLines->groupBy('payment_id')->map(fn ($lines) => [
            'payment' => $lines->first()->payment,
            'amount' => $lines->sum('amount'),
        ]);

        return view('invoices.show', compact('invoice', 'payments'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['student.guardian', 'student.gradeLevel', 'academicYear', 'items.feeType', 'installments']);

        return view('invoices.print', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        if ($invoice->voided_at) {
            return redirect()->route('invoices.show', $invoice)->with('error', 'Tagihan yang dibatalkan tidak dapat diubah.');
        }
        $invoice->load(['items', 'installments', 'student.gradeLevel']);

        return view('invoices.form', $this->formData($invoice));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $this->validated($request, $invoice);
        $this->billing->update($invoice, $data, $request->input('items', []), $request->boolean('use_installments') ? $request->input('installments', []) : []);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function void(Request $request, Invoice $invoice)
    {
        $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'alasan pembatalan']);
        $this->billing->void($invoice, $request->input('reason'));

        return back()->with('success', 'Tagihan dibatalkan.');
    }

    protected function formData(Invoice $invoice): array
    {
        $items = $invoice->exists
            ? $invoice->items->map(fn ($i) => [
                'id' => $i->id, 'fee_type_id' => $i->fee_type_id, 'description' => $i->description,
                'service_date' => $i->service_date?->format('Y-m-d'), 'quantity' => $i->quantity + 0,
                'unit_price' => $i->unit_price, 'discount_percent' => $i->discount_percent + 0,
                'discount_note' => $i->discount_note, 'paid' => $i->paid_amount,
            ])->values()
            : collect([['fee_type_id' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0, 'discount_percent' => 0, 'discount_note' => '', 'paid' => 0]]);

        return [
            'invoice' => $invoice,
            'student' => $invoice->student_id ? Student::with('gradeLevel')->find($invoice->student_id) : null,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'fees' => FeeType::ordered()->where('is_active', true)->get(['id', 'name', 'default_amount']),
            'items' => old('items', $items),
            'installments' => old('installments', $invoice->installments?->map(fn ($i) => [
                'label' => $i->label, 'due_date' => $i->due_date?->format('Y-m-d'), 'amount' => $i->amount,
            ])->values() ?? []),
        ];
    }

    protected function validated(Request $request, ?Invoice $invoice = null): array
    {
        return $request->validate([
            'student_id' => [$invoice ? 'nullable' : 'required', 'exists:students,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'payment_scheme' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_type_id' => ['required', 'exists:fee_types,id'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.service_date' => ['nullable', 'date'],
        ], [
            'items.*.fee_type_id.required' => 'Jenis biaya pada setiap baris wajib dipilih.',
            'items.*.discount_percent.max' => 'Diskon maksimal 100%.',
        ]);
    }
}
