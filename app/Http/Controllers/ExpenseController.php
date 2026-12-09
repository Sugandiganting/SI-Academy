<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $query = Expense::with(['category', 'method'])
            ->whereBetween('expense_date', [$from, $to])
            ->when($request->filled('category'), fn ($q) => $q->where('expense_category_id', $request->integer('category')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('description', 'like', '%'.$request->q.'%')
                ->orWhere('payee', 'like', '%'.$request->q.'%')->orWhere('number', 'like', '%'.$request->q.'%')))
            ->when($request->input('show') !== 'batal', fn ($q) => $q->whereNull('voided_at'), fn ($q) => $q->whereNotNull('voided_at'));

        return view('expenses.index', [
            'expenses' => (clone $query)->latest('expense_date')->latest('id')->paginate(per_page(25))->withQueryString(),
            'total' => (clone $query)->sum('amount'),
            'from' => $from, 'to' => $to,
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('expenses.form', $this->formData(new Expense(['expense_date' => now()])));
    }

    public function store(Request $request, NumberGenerator $numbers)
    {
        $data = $this->validated($request);
        $expense = new Expense($data);
        $expense->number = $numbers->next('expense', $expense->expense_date, 'expenses');
        $expense->created_by = auth()->id();
        if ($request->hasFile('attachment')) {
            $expense->attachment_path = $request->file('attachment')->store('expenses');
        }
        $expense->save();

        return redirect()->route('expenses.index', ['from' => $expense->expense_date->startOfMonth()->toDateString(), 'to' => $expense->expense_date->toDateString()])
            ->with('success', "Pengeluaran {$expense->number} tersimpan.");
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', $this->formData($expense));
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->fill($this->validated($request));
        if ($request->hasFile('attachment')) {
            $expense->attachment_path = $request->file('attachment')->store('expenses');
        }
        $expense->save();

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran diperbarui.');
    }

    public function void(Request $request, Expense $expense)
    {
        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $expense->update(['voided_at' => now(), 'void_reason' => $request->input('reason')]);
        $expense->bankTransactions()->update(['expense_id' => null]);

        return back()->with('success', 'Pengeluaran dibatalkan.');
    }

    public function attachment(Expense $expense)
    {
        abort_unless($expense->attachment_path && Storage::exists($expense->attachment_path), 404);

        return Storage::response($expense->attachment_path);
    }

    protected function formData(Expense $expense): array
    {
        return [
            'expense' => $expense,
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'methods' => PaymentMethod::ordered()->where('is_active', true)->get(),
        ];
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'payee' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [], ['payee' => 'dibayar kepada', 'attachment' => 'lampiran']);
        $data['amount'] = parse_money($data['amount']);
        if ($data['amount'] <= 0) {
            throw ValidationException::withMessages(['amount' => 'Jumlah pengeluaran harus lebih dari 0.']);
        }
        unset($data['attachment']);

        return $data;
    }
}
