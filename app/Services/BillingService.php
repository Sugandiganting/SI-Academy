<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(private NumberGenerator $numbers) {}

    /**
     * @param  array  $data  student_id, academic_year_id, title, issue_date, due_date, payment_scheme, notes
     * @param  array  $items  [fee_type_id, description, service_date, quantity, unit_price, discount_percent, discount_note, discount_amount?]
     * @param  array  $installments  [label, due_date, amount]
     */
    public function create(array $data, array $items, array $installments = []): Invoice
    {
        return DB::transaction(function () use ($data, $items, $installments) {
            $student = Student::findOrFail($data['student_id']);
            $invoice = new Invoice([
                'student_id' => $student->id,
                'academic_year_id' => $data['academic_year_id'] ?? AcademicYear::active()?->id,
                'grade_level_id' => $data['grade_level_id'] ?? $student->grade_level_id,
                'title' => $data['title'],
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'payment_scheme' => $data['payment_scheme'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            $invoice->number = $data['number'] ?? $this->numbers->next('invoice', $invoice->issue_date, 'invoices');
            $invoice->save();

            $this->syncItems($invoice, $items);
            $this->syncInstallments($invoice, $installments);
            $invoice->refreshTotals();

            return $invoice->fresh(['items', 'installments']);
        });
    }

    public function update(Invoice $invoice, array $data, array $items, array $installments = []): Invoice
    {
        if ($invoice->voided_at) {
            throw ValidationException::withMessages(['invoice' => 'Tagihan yang sudah dibatalkan tidak dapat diubah.']);
        }

        return DB::transaction(function () use ($invoice, $data, $items, $installments) {
            $invoice->fill(collect($data)->only([
                'academic_year_id', 'title', 'issue_date', 'due_date', 'payment_scheme', 'notes',
            ])->all());
            $invoice->save();

            $this->syncItems($invoice, $items);
            $this->syncInstallments($invoice, $installments);
            $invoice->refreshTotals();

            return $invoice->fresh(['items', 'installments']);
        });
    }

    /** Simpan item; item lama yang tidak dikirim akan dihapus bila belum ada pembayaran. */
    protected function syncItems(Invoice $invoice, array $items): void
    {
        $items = array_values(array_filter($items, fn ($i) => ! empty($i['fee_type_id'])));
        if (! $items) {
            throw ValidationException::withMessages(['items' => 'Tagihan harus memiliki minimal satu item biaya.']);
        }

        $keep = [];
        foreach ($items as $idx => $row) {
            $qty = (float) ($row['quantity'] ?? 1) ?: 1;
            $price = parse_money($row['unit_price'] ?? 0);
            $pct = (float) str_replace(',', '.', (string) ($row['discount_percent'] ?? 0));
            $calc = InvoiceItem::compute($qty, $price, $pct, isset($row['discount_amount']) && $row['discount_amount'] !== '' ? parse_money($row['discount_amount']) : null);

            $item = ! empty($row['id']) ? $invoice->items()->whereKey($row['id'])->first() : null;
            $item ??= new InvoiceItem(['invoice_id' => $invoice->id]);

            if ($item->exists && $calc['amount'] < $item->paid_amount) {
                throw ValidationException::withMessages([
                    'items' => "Nilai item {$item->label} tidak boleh lebih kecil dari yang sudah dibayar (".rupiah($item->paid_amount).').',
                ]);
            }

            $item->fill([
                'fee_type_id' => $row['fee_type_id'],
                'description' => $row['description'] ?? null,
                'service_date' => $row['service_date'] ?? null,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount_percent' => $pct,
                'discount_amount' => $calc['discount_amount'],
                'discount_note' => $row['discount_note'] ?? null,
                'amount' => $calc['amount'],
                'sort_order' => $idx,
            ])->save();
            $keep[] = $item->id;
        }

        $toDelete = $invoice->items()->whereNotIn('id', $keep)->get();
        foreach ($toDelete as $old) {
            if ($old->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'items' => "Item {$old->label} sudah ada pembayaran sehingga tidak bisa dihapus.",
                ]);
            }
            $old->delete();
        }
    }

    protected function syncInstallments(Invoice $invoice, array $installments): void
    {
        $invoice->installments()->delete();
        $installments = array_values(array_filter($installments, fn ($r) => parse_money($r['amount'] ?? 0) > 0));
        if (! $installments) {
            return;
        }

        $total = $invoice->items()->sum('amount');
        $sum = array_sum(array_map(fn ($r) => parse_money($r['amount']), $installments));
        if ($sum !== (int) $total) {
            throw ValidationException::withMessages([
                'installments' => 'Jumlah cicilan ('.rupiah($sum).') harus sama dengan total tagihan ('.rupiah($total).').',
            ]);
        }

        foreach ($installments as $i => $row) {
            $invoice->installments()->create([
                'sequence' => $i + 1,
                'label' => $row['label'] ?: 'Cicilan '.($i + 1),
                'due_date' => $row['due_date'] ?: null,
                'amount' => parse_money($row['amount']),
            ]);
        }
    }

    /** Bagi rata total menjadi n cicilan bulanan; sisa pembulatan masuk cicilan terakhir. */
    public static function splitInstallments(int $total, int $count, $firstDue, int $intervalMonths = 1, string $labelPrefix = 'Cicilan'): array
    {
        $count = max(1, $count);
        $base = intdiv($total, $count);
        $rows = [];
        $date = $firstDue ? Carbon::parse($firstDue) : null;
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'label' => $labelPrefix.' '.($i + 1),
                'due_date' => $date?->copy()->addMonthsNoOverflow($i * $intervalMonths)->toDateString(),
                'amount' => $i === $count - 1 ? $total - $base * ($count - 1) : $base,
            ];
        }

        return $rows;
    }

    public function void(Invoice $invoice, string $reason): void
    {
        if ($invoice->paid_amount > 0) {
            throw ValidationException::withMessages([
                'invoice' => 'Tagihan sudah ada pembayaran. Batalkan pembayarannya terlebih dahulu.',
            ]);
        }
        $invoice->update(['voided_at' => now(), 'void_reason' => $reason, 'status' => 'batal']);
    }

    /**
     * Tagihan massal (mis. catering harian): satu baris per siswa.
     * mode 'append' = tambahkan ke tagihan terbuka dengan judul yang sama bila ada.
     *
     * @return array{created:int, appended:int}
     */
    public function bulk(array $common, array $rows, string $mode = 'append'): array
    {
        $created = 0;
        $appended = 0;

        DB::transaction(function () use ($common, $rows, $mode, &$created, &$appended) {
            foreach ($rows as $row) {
                $student = Student::find($row['student_id']);
                if (! $student) {
                    continue;
                }
                $itemData = [
                    'fee_type_id' => $common['fee_type_id'],
                    'description' => $row['description'] ?? $common['description'] ?? null,
                    'service_date' => $common['service_date'] ?? null,
                    'quantity' => $row['quantity'] ?? 1,
                    'unit_price' => $row['unit_price'] ?? $common['unit_price'],
                    'discount_percent' => $row['discount_percent'] ?? 0,
                ];

                $existing = $mode === 'append'
                    ? Invoice::where('student_id', $student->id)->whereNull('voided_at')
                        ->where('title', $common['title'])->latest('id')->first()
                    : null;

                if ($existing) {
                    $calc = InvoiceItem::compute((float) $itemData['quantity'] ?: 1, parse_money($itemData['unit_price']), (float) $itemData['discount_percent']);
                    $existing->items()->create([
                        'fee_type_id' => $itemData['fee_type_id'],
                        'description' => $itemData['description'],
                        'service_date' => $itemData['service_date'],
                        'quantity' => (float) $itemData['quantity'] ?: 1,
                        'unit_price' => parse_money($itemData['unit_price']),
                        'discount_percent' => (float) $itemData['discount_percent'],
                        'discount_amount' => $calc['discount_amount'],
                        'amount' => $calc['amount'],
                        'sort_order' => $existing->items()->count(),
                    ]);
                    if ($existing->installments()->exists()) {
                        // Jadwal cicilan lama tidak lagi sesuai total; hapus agar tidak membingungkan.
                        $existing->installments()->delete();
                    }
                    if (! empty($common['due_date']) && (! $existing->due_date || $existing->due_date->lt(Carbon::parse($common['due_date'])))) {
                        $existing->due_date = $common['due_date'];
                        $existing->save();
                    }
                    $existing->refreshTotals();
                    $appended++;
                } else {
                    $this->create([
                        'student_id' => $student->id,
                        'academic_year_id' => $common['academic_year_id'] ?? null,
                        'title' => $common['title'],
                        'issue_date' => $common['issue_date'] ?? now()->toDateString(),
                        'due_date' => $common['due_date'] ?? null,
                        'payment_scheme' => $common['payment_scheme'] ?? null,
                    ], [$itemData]);
                    $created++;
                }
            }
        });

        return ['created' => $created, 'appended' => $appended];
    }
}
