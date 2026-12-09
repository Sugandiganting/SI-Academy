<?php

namespace App\Http\Controllers;

use App\Mail\ReceiptMail;
use App\Models\BankTransaction;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Services\PaymentService;
use App\Support\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    protected function filtered(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        return [$from, $to, Payment::with(['student.gradeLevel', 'guardian', 'method', 'lines.feeType', 'lines.student'])
            ->whereBetween('payment_date', [$from, $to])
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = $request->input('q');
                $q->where(fn ($w) => $w->where('receipt_no', 'like', "%{$t}%")->orWhere('payer_name', 'like', "%{$t}%")
                    ->orWhere('notes', 'like', "%{$t}%")->orWhere('reference', 'like', "%{$t}%")
                    ->orWhereHas('student', fn ($s) => $s->search($t))
                    ->orWhereHas('lines.student', fn ($s) => $s->search($t))
                    ->orWhereHas('guardian', fn ($g) => $g->where('name', 'like', "%{$t}%")));
            })
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method_id', $request->integer('method')))
            ->when($request->filled('fee'), fn ($q) => $q->whereHas('lines', fn ($l) => $l->where('fee_type_id', $request->integer('fee'))))
            ->when($request->input('show') !== 'batal', fn ($q) => $q->whereNull('voided_at'), fn ($q) => $q->whereNotNull('voided_at'))];
    }

    public function index(Request $request)
    {
        [$from, $to, $query] = $this->filtered($request);

        return view('payments.index', [
            'payments' => (clone $query)->latest('payment_date')->latest('id')->paginate(per_page(25))->withQueryString(),
            'total' => (clone $query)->sum('amount'),
            'from' => $from, 'to' => $to,
            'methods' => PaymentMethod::ordered()->get(),
            'fees' => FeeType::ordered()->get(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to, $query] = $this->filtered($request);
        $rows = [];
        foreach ($query->orderBy('payment_date')->orderBy('id')->get() as $p) {
            foreach ($p->lines as $l) {
                $rows[] = [
                    $p->payment_date->format('Y-m-d'), $p->receipt_no, $l->student?->name ?? $p->payer,
                    $l->student?->gradeLevel?->code ?? $p->student?->gradeLevel?->code, $l->feeType?->name,
                    $l->description, $p->method?->name, $l->amount, $p->reference, $p->notes,
                ];
            }
        }

        return Excel::download("pembayaran-{$from}-sd-{$to}.xlsx", [[
            'title' => 'Pemasukan',
            'heading' => [setting('school_name').' - Daftar Pemasukan', 'Periode '.tgl($from).' s.d. '.tgl($to)],
            'headers' => ['Tanggal', 'No. Kwitansi', 'Siswa / Pembayar', 'Kelas', 'Jenis Biaya', 'Keterangan', 'Metode', 'Jumlah', 'Referensi', 'Catatan'],
            'rows' => $rows,
            'money' => [7],
        ]]);
    }

    public function create(Request $request)
    {
        $student = $request->filled('student_id') ? Student::with(['gradeLevel', 'guardian'])->find($request->integer('student_id')) : null;
        $guardian = $request->filled('guardian_id') ? Guardian::find($request->integer('guardian_id')) : $student?->guardian;

        $bankTx = $request->filled('bank_transaction_id') ? BankTransaction::with('bankAccount.paymentMethods')->find($request->integer('bank_transaction_id')) : null;

        return view('payments.create', [
            'bankTx' => $bankTx,
            'student' => $student,
            'guardian' => $guardian,
            'methods' => PaymentMethod::ordered()->where('is_active', true)->get(),
            'fees' => FeeType::ordered()->where('is_active', true)->get(['id', 'name']),
            'mode' => $request->input('mode', $guardian && ! $student ? 'guardian' : 'student'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:student,guardian,other'],
            'payment_date' => ['required', 'date'],
            'student_id' => ['nullable', 'required_if:mode,student', 'exists:students,id'],
            'guardian_id' => ['nullable', 'required_if:mode,guardian', 'exists:guardians,id'],
            'payer_name' => ['nullable', 'required_if:mode,other', 'string', 'max:255'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'receipt_no' => ['nullable', 'string', 'max:50', 'unique:payments,receipt_no'],
            'bank_transaction_id' => ['nullable', 'exists:bank_transactions,id'],
            'lines' => ['nullable', 'array'],
            'lines.*.amount' => ['nullable'],
            'extra' => ['nullable', 'array'],
            'extra.*.fee_type_id' => ['nullable', 'exists:fee_types,id'],
        ], [
            'student_id.required_if' => 'Pilih siswa.',
            'guardian_id.required_if' => 'Pilih orang tua.',
            'payer_name.required_if' => 'Isi nama pembayar.',
        ], ['receipt_no' => 'no. kwitansi']);

        $lines = collect($request->input('lines', []))
            ->filter(fn ($l) => parse_money($l['amount'] ?? 0) > 0)
            ->map(fn ($l) => ['invoice_item_id' => $l['invoice_item_id'], 'amount' => $l['amount']])
            ->values()->all();
        foreach ($request->input('extra', []) as $x) {
            if (parse_money($x['amount'] ?? 0) != 0) {
                $lines[] = [
                    'fee_type_id' => $x['fee_type_id'] ?? null,
                    'student_id' => $x['student_id'] ?? ($data['mode'] === 'student' ? $data['student_id'] : null),
                    'description' => $x['description'] ?? null,
                    'amount' => $x['amount'],
                ];
            }
        }

        $payment = $this->payments->create([
            'payment_date' => $data['payment_date'],
            'student_id' => $data['mode'] === 'student' ? $data['student_id'] : null,
            'guardian_id' => $data['mode'] === 'guardian' ? $data['guardian_id']
                : ($data['mode'] === 'student' ? Student::find($data['student_id'])?->guardian_id : null),
            'payer_name' => $data['mode'] === 'other' ? $data['payer_name'] : null,
            'payment_method_id' => $data['payment_method_id'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'receipt_no' => $data['receipt_no'] ?? null,
        ], $lines);

        if (! empty($data['bank_transaction_id'])) {
            BankTransaction::whereKey($data['bank_transaction_id'])->update(['payment_id' => $payment->id]);
        }

        return redirect()->route('payments.show', $payment)
            ->with('success', "Pembayaran tersimpan dengan no. kwitansi <strong>{$payment->receipt_no}</strong>.");
    }

    public function show(Payment $payment)
    {
        $payment->load(['lines.feeType', 'lines.invoice', 'lines.student.gradeLevel', 'student.gradeLevel', 'guardian', 'method', 'creator', 'voider', 'bankTransactions.bankAccount']);

        return view('payments.show', compact('payment'));
    }

    public function receipt(Payment $payment)
    {
        $payment->load(['lines.feeType', 'lines.invoice', 'lines.student.gradeLevel', 'student.gradeLevel', 'guardian', 'method', 'creator']);

        return view('payments.receipt', compact('payment'));
    }

    public function void(Request $request, Payment $payment)
    {
        $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'alasan pembatalan']);
        $this->payments->void($payment, $request->input('reason'));

        return back()->with('success', 'Pembayaran '.$payment->receipt_no.' dibatalkan. Sisa tagihan terkait sudah dihitung ulang.');
    }

    public function sendReceipt(Request $request, Payment $payment)
    {
        $payment->load(['lines.feeType', 'lines.student', 'guardian', 'student.guardian', 'method']);
        $email = $request->input('email') ?: ($payment->guardian?->email ?? $payment->student?->guardian?->email);
        if (! $email) {
            return back()->with('error', 'Email orang tua belum diisi.');
        }
        try {
            Mail::to($email)->send(new ReceiptMail($payment));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim email: '.$e->getMessage());
        }

        return back()->with('success', "Kwitansi dikirim ke {$email}.");
    }
}
