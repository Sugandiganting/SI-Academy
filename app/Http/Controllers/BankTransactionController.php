<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Services\NumberGenerator;
use App\Support\Excel;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BankTransactionController extends Controller
{
    public function index(Request $request)
    {
        $accounts = BankAccount::orderBy('name')->get();
        $account = $accounts->firstWhere('id', $request->integer('account')) ?? $accounts->first();
        // Bawaan: dari awal bulan mutasi terakhir rekening ini (agar tidak kosong bila bulan berjalan belum ada mutasi)
        $last = $account ? BankTransaction::where('bank_account_id', $account->id)->max('transaction_date') : null;
        $defaultFrom = Carbon::parse(min($last ?? now()->toDateString(), now()->toDateString()))->startOfMonth()->toDateString();
        $from = $request->input('from', $defaultFrom);
        $to = $request->input('to', now()->toDateString());

        $rows = collect();
        $opening = 0;
        if ($account) {
            $before = BankTransaction::where('bank_account_id', $account->id)->whereDate('transaction_date', '<', $from)
                ->selectRaw('COALESCE(SUM(amount_in),0) as i, COALESCE(SUM(amount_out),0) as o')->first();
            $opening = (int) $account->opening_balance + (int) $before->i - (int) $before->o;
            $rows = BankTransaction::with(['payment', 'expense'])->where('bank_account_id', $account->id)
                ->whereBetween('transaction_date', [$from, $to])
                ->when($request->input('match') === 'belum', fn ($q) => $q->whereNull('payment_id')->whereNull('expense_id')->whereNull('match_note'))
                ->when($request->input('match') === 'sudah', fn ($q) => $q->where(fn ($w) => $w->whereNotNull('payment_id')->orWhereNotNull('expense_id')->orWhereNotNull('match_note')))
                ->orderBy('transaction_date')->orderBy('id')->get();
            // Saldo berjalan dihitung dari seluruh mutasi periode, sebelum dipecah per halaman
            $bal = $opening;
            foreach ($rows as $t) {
                $bal += $t->amount_in - $t->amount_out;
                $t->running_balance = $bal;
            }
        }
        $page = PerPage::paginate($rows, 'semua');

        return view('bank.index', compact('accounts', 'account', 'from', 'to', 'rows', 'page', 'opening'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bank_account_id' => ['required', 'exists:bank_accounts,id'],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'amount_in' => ['nullable'],
            'amount_out' => ['nullable'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);
        $data['amount_in'] = abs(parse_money($data['amount_in'] ?? 0));
        $data['amount_out'] = abs(parse_money($data['amount_out'] ?? 0));
        if (! $data['amount_in'] && ! $data['amount_out']) {
            return back()->withInput()->with('error', 'Isi dana masuk atau dana keluar.');
        }
        $data['source'] = 'manual';
        $data['created_by'] = auth()->id();
        $data['fingerprint'] = BankTransaction::makeFingerprint($data['bank_account_id'], $data['transaction_date'], $data['description'], $data['amount_in'], $data['amount_out']);
        BankTransaction::create($data);

        return back()->with('success', 'Mutasi ditambahkan.');
    }

    public function destroy(BankTransaction $transaction)
    {
        $transaction->delete();

        return back()->with('success', 'Mutasi dihapus.');
    }

    // ---------------- Impor ----------------

    public function importForm()
    {
        return view('bank.import', ['accounts' => BankAccount::orderBy('name')->get()]);
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'bank_account_id' => ['required', 'exists:bank_accounts,id'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);
        $ext = strtolower($request->file('file')->getClientOriginalExtension() ?: 'csv');
        $path = $request->file('file')->storeAs('imports', Str::uuid().'.'.$ext);
        $rows = Excel::read(Storage::path($path));
        $rows = array_values(array_filter($rows, fn ($r) => collect($r)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty()));

        // Tebak baris header & kolom
        $headerIdx = 0;
        foreach (array_slice($rows, 0, 20) as $i => $r) {
            $line = strtolower(implode(' ', array_map('strval', $r)));
            if (str_contains($line, 'tanggal') || str_contains($line, 'date') || str_contains($line, 'keterangan')) {
                $headerIdx = $i;
                break;
            }
        }
        $guess = ['date' => null, 'desc' => null, 'in' => null, 'out' => null, 'amount' => null, 'type' => null, 'balance' => null];
        foreach (($rows[$headerIdx] ?? []) as $c => $h) {
            $h = strtolower(trim((string) $h));
            if ($guess['date'] === null && (str_contains($h, 'tanggal') || str_contains($h, 'date') || $h === 'tgl')) {
                $guess['date'] = $c;
            } elseif ($guess['desc'] === null && (str_contains($h, 'keterangan') || str_contains($h, 'deskripsi') || str_contains($h, 'description') || str_contains($h, 'remark'))) {
                $guess['desc'] = $c;
            } elseif (str_contains($h, 'kredit') || str_contains($h, 'credit') || str_contains($h, 'masuk')) {
                $guess['in'] = $c;
            } elseif (str_contains($h, 'debet') || str_contains($h, 'debit') || str_contains($h, 'keluar')) {
                $guess['out'] = $c;
            } elseif (str_contains($h, 'jumlah') || str_contains($h, 'amount') || str_contains($h, 'mutasi') || str_contains($h, 'nominal')) {
                $guess['amount'] = $c;
            } elseif (str_contains($h, 'saldo') || str_contains($h, 'balance')) {
                $guess['balance'] = $c;
            } elseif ($h === 'db/cr' || $h === 'cr/db' || $h === 'd/k' || $h === 'tipe' || $h === 'type') {
                $guess['type'] = $c;
            }
        }

        return view('bank.import-map', [
            'account' => BankAccount::find($request->integer('bank_account_id')),
            'path' => $path,
            'rows' => array_slice($rows, 0, 25),
            'totalRows' => count($rows),
            'cols' => max(array_map('count', $rows ?: [[]])),
            'headerIdx' => $headerIdx,
            'guess' => $guess,
        ]);
    }

    public function importStore(Request $request)
    {
        $data = $request->validate([
            'bank_account_id' => ['required', 'exists:bank_accounts,id'],
            'path' => ['required', 'string'],
            'start_row' => ['required', 'integer', 'min:1'],
            'col_date' => ['required', 'integer'],
            'col_desc' => ['required', 'integer'],
            'amount_mode' => ['required', 'in:split,single'],
            'col_in' => ['nullable', 'integer'],
            'col_out' => ['nullable', 'integer'],
            'col_amount' => ['nullable', 'integer'],
            'col_type' => ['nullable', 'integer'],
            'col_balance' => ['nullable', 'integer'],
            'col_desc2' => ['nullable', 'integer'],
            'date_order' => ['required', 'in:dmy,mdy,ymd'],
            'out_is_debit' => ['nullable'],
        ]);
        abort_unless(str_starts_with($data['path'], 'imports/') && Storage::exists($data['path']), 404);

        $rows = array_values(array_filter(Excel::read(Storage::path($data['path'])),
            fn ($r) => collect($r)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty()));
        $batch = now()->format('YmdHis');
        $created = 0;
        $skipped = 0;
        $invalid = 0;

        DB::transaction(function () use ($rows, $data, $batch, &$created, &$skipped, &$invalid) {
            foreach (array_slice($rows, $data['start_row'] - 1) as $r) {
                $date = $this->parseDate($r[$data['col_date']] ?? null, $data['date_order']);
                $desc = trim((string) ($r[$data['col_desc']] ?? ''));
                if (isset($data['col_desc2']) && $data['col_desc2'] !== null) {
                    $desc = trim($desc.' '.($r[$data['col_desc2']] ?? ''));
                }
                if (! $date || $desc === '') {
                    $invalid++;

                    continue;
                }
                if ($data['amount_mode'] === 'split') {
                    $in = abs($this->bankAmount($r[$data['col_in']] ?? 0));
                    $out = abs($this->bankAmount($r[$data['col_out']] ?? 0));
                } else {
                    $raw = (string) ($r[$data['col_amount']] ?? '');
                    $type = strtoupper(trim((string) (isset($data['col_type']) ? ($r[$data['col_type']] ?? '') : '').' '.$raw));
                    $val = $this->bankAmount($raw);
                    $isOut = str_contains($type, 'DB') || str_contains($type, 'DEBET') || str_contains($type, 'DEBIT') || preg_match('/(^|\s)D(\s|$)/', $type) || $val < 0;
                    $in = $isOut ? 0 : abs($val);
                    $out = $isOut ? abs($val) : 0;
                }
                if (! $in && ! $out) {
                    $invalid++;

                    continue;
                }
                $fp = BankTransaction::makeFingerprint($data['bank_account_id'], $date, $desc, $in, $out);
                if (BankTransaction::where('bank_account_id', $data['bank_account_id'])->where('fingerprint', $fp)->exists()) {
                    $skipped++;

                    continue;
                }
                BankTransaction::create([
                    'bank_account_id' => $data['bank_account_id'],
                    'transaction_date' => $date,
                    'description' => Str::limit($desc, 495),
                    'amount_in' => $in,
                    'amount_out' => $out,
                    'balance' => isset($data['col_balance']) && $data['col_balance'] !== null ? $this->bankAmount($r[$data['col_balance']] ?? null) : null,
                    'source' => 'import',
                    'import_batch' => $batch,
                    'fingerprint' => $fp,
                    'created_by' => auth()->id(),
                ]);
                $created++;
            }
        });
        Storage::delete($data['path']);

        $auto = $this->runAutoMatch(BankAccount::find($data['bank_account_id']));

        return redirect()->route('bank.index', ['account' => $data['bank_account_id'], 'from' => now()->subMonths(3)->startOfMonth()->toDateString()])
            ->with('success', "Impor selesai: {$created} mutasi baru, {$skipped} dilewati karena sudah ada, {$invalid} baris diabaikan (bukan transaksi). {$auto} mutasi otomatis dicocokkan.");
    }

    protected function parseDate($v, string $order): ?string
    {
        if ($v instanceof \DateTimeInterface || (is_numeric($v) && $v > 20000)) {
            return Excel::toDate($v);
        }
        $s = trim((string) $v);
        if (! preg_match('/(\d{1,4})[\/\-.](\d{1,2})(?:[\/\-.](\d{2,4}))?/', $s, $m)) {
            return Excel::toDate($s);
        }
        $a = (int) $m[1];
        $b = (int) $m[2];
        $c = isset($m[3]) ? (int) $m[3] : (int) now()->year; // BCA kadang hanya dd/mm
        if ($c < 100) {
            $c += 2000;
        }
        [$y, $mo, $d] = match ($order) {
            'ymd' => [$a, $b, $c],
            'mdy' => [$c, $a, $b],
            default => [$c, $b, $a],
        };
        if (strlen($m[1]) === 4) {
            [$y, $mo, $d] = [$a, $b, $c];
        }

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }

    /** Parse angka mutasi: "1,500,000.00 CR", "1.500.000,00", "-250000". */
    protected function bankAmount($v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }
        if (is_int($v) || is_float($v)) {
            return (int) round($v);
        }
        $s = strtoupper(trim((string) $v));
        $neg = str_starts_with($s, '-') || str_starts_with($s, '(');
        $s = preg_replace('/[^\d.,]/', '', $s);
        if (preg_match('/[.,](\d{1,2})$/', $s)) {
            $s = preg_replace('/[.,]\d{1,2}$/', '', $s);
        }
        $n = (int) preg_replace('/\D/', '', $s);

        return $neg ? -$n : $n;
    }

    // ---------------- Pencocokan ----------------

    public function match(BankTransaction $transaction)
    {
        $transaction->load('bankAccount');
        $date = $transaction->transaction_date;
        $window = [$date->copy()->subDays(10)->toDateString(), $date->copy()->addDays(10)->toDateString()];
        $matchedPayments = BankTransaction::whereNotNull('payment_id')->pluck('payment_id');
        $matchedExpenses = BankTransaction::whereNotNull('expense_id')->pluck('expense_id');

        $payments = collect();
        $expenses = collect();
        if ($transaction->amount_in > 0) {
            $payments = Payment::with(['method', 'student', 'guardian', 'lines.student'])->valid()
                ->whereNotIn('id', $matchedPayments)
                ->where(fn ($q) => $q->where('amount', $transaction->amount_in)->orWhereBetween('payment_date', $window))
                ->orderByRaw('CASE WHEN amount = ? THEN 0 ELSE 1 END', [$transaction->amount_in])
                ->orderBy('payment_date', 'desc')->limit(40)->get();
        } else {
            $expenses = Expense::with(['category', 'method'])->valid()->whereNotIn('id', $matchedExpenses)
                ->where(fn ($q) => $q->where('amount', $transaction->amount_out)->orWhereBetween('expense_date', $window))
                ->orderByRaw('CASE WHEN amount = ? THEN 0 ELSE 1 END', [$transaction->amount_out])
                ->orderBy('expense_date', 'desc')->limit(40)->get();
        }

        return view('bank.match', [
            'tx' => $transaction,
            'payments' => $payments,
            'expenses' => $expenses,
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function saveMatch(Request $request, BankTransaction $transaction, NumberGenerator $numbers)
    {
        $action = $request->input('action');
        if ($action === 'payment') {
            $request->validate(['payment_id' => ['required', 'exists:payments,id']]);
            $transaction->update(['payment_id' => $request->integer('payment_id'), 'expense_id' => null, 'match_note' => null]);
        } elseif ($action === 'expense') {
            $request->validate(['expense_id' => ['required', 'exists:expenses,id']]);
            $transaction->update(['expense_id' => $request->integer('expense_id'), 'payment_id' => null, 'match_note' => null]);
        } elseif ($action === 'new_expense') {
            $data = $request->validate([
                'expense_category_id' => ['required', 'exists:expense_categories,id'],
                'description' => ['required', 'string', 'max:255'],
            ]);
            $method = $transaction->bankAccount->paymentMethods()->first();
            $expense = Expense::create([
                'number' => $numbers->next('expense', $transaction->transaction_date, 'expenses'),
                'expense_date' => $transaction->transaction_date,
                'expense_category_id' => $data['expense_category_id'],
                'description' => $data['description'],
                'amount' => $transaction->amount_out,
                'payment_method_id' => $method?->id,
                'reference' => 'Mutasi '.$transaction->bankAccount->name,
                'created_by' => auth()->id(),
            ]);
            $transaction->update(['expense_id' => $expense->id, 'payment_id' => null, 'match_note' => null]);
        } elseif ($action === 'note') {
            $request->validate(['match_note' => ['required', 'string', 'max:255']]);
            $transaction->update(['match_note' => $request->input('match_note'), 'payment_id' => null, 'expense_id' => null]);
        }

        return redirect()->route('bank.index', ['account' => $transaction->bank_account_id,
            'from' => $transaction->transaction_date->copy()->startOfMonth()->toDateString(),
            'to' => $transaction->transaction_date->copy()->endOfMonth()->toDateString()])
            ->with('success', 'Mutasi berhasil dicocokkan.');
    }

    public function unmatch(BankTransaction $transaction)
    {
        $transaction->update(['payment_id' => null, 'expense_id' => null, 'match_note' => null]);

        return back()->with('success', 'Pencocokan dilepas.');
    }

    public function autoMatch(Request $request)
    {
        $account = BankAccount::findOrFail($request->integer('account'));
        $n = $this->runAutoMatch($account);

        return back()->with('success', "{$n} mutasi berhasil dicocokkan otomatis (nominal sama, tanggal berdekatan, metode sesuai rekening).");
    }

    /** Cocokkan otomatis: nominal persis sama, selisih tanggal ≤ 3 hari, kandidat tunggal. */
    protected function runAutoMatch(?BankAccount $account): int
    {
        if (! $account) {
            return 0;
        }
        $methodIds = $account->paymentMethods()->pluck('id');
        $count = 0;
        $txs = BankTransaction::where('bank_account_id', $account->id)
            ->whereNull('payment_id')->whereNull('expense_id')->whereNull('match_note')->get();

        foreach ($txs as $tx) {
            $from = Carbon::parse($tx->transaction_date)->subDays(3)->toDateString();
            $to = Carbon::parse($tx->transaction_date)->addDays(3)->toDateString();
            if ($tx->amount_in > 0) {
                $cands = Payment::valid()->where('amount', $tx->amount_in)->whereBetween('payment_date', [$from, $to])
                    ->when($methodIds->isNotEmpty(), fn ($q) => $q->whereIn('payment_method_id', $methodIds))
                    ->whereNotIn('id', BankTransaction::whereNotNull('payment_id')->pluck('payment_id'))->limit(2)->get();
                if ($cands->count() === 1) {
                    $tx->update(['payment_id' => $cands->first()->id]);
                    $count++;
                }
            } elseif ($tx->amount_out > 0) {
                $cands = Expense::valid()->where('amount', $tx->amount_out)->whereBetween('expense_date', [$from, $to])
                    ->whereNotIn('id', BankTransaction::whereNotNull('expense_id')->pluck('expense_id'))->limit(2)->get();
                if ($cands->count() === 1) {
                    $tx->update(['expense_id' => $cands->first()->id]);
                    $count++;
                }
            }
        }

        return $count;
    }
}
