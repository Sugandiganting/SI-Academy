<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private NumberGenerator $numbers) {}

    /**
     * @param  array  $data  payment_date, student_id, guardian_id, payer_name, payment_method_id, reference, notes, receipt_no?
     * @param  array  $lines  [invoice_item_id?, fee_type_id?, student_id?, description?, amount]
     */
    public function create(array $data, array $lines): Payment
    {
        $lines = array_values(array_filter($lines, fn ($l) => parse_money($l['amount'] ?? 0) != 0));
        if (! $lines) {
            throw ValidationException::withMessages(['lines' => 'Isi minimal satu nominal pembayaran.']);
        }

        return DB::transaction(function () use ($data, $lines) {
            $payment = new Payment([
                'payment_date' => $data['payment_date'],
                'student_id' => $data['student_id'] ?? null,
                'guardian_id' => $data['guardian_id'] ?? null,
                'payer_name' => $data['payer_name'] ?? null,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
            $payment->receipt_no = ! empty($data['receipt_no'])
                ? $data['receipt_no']
                : $this->numbers->next('receipt', $payment->payment_date, 'payments', 'receipt_no');
            $payment->save();

            $total = 0;
            $invoiceIds = [];
            foreach ($lines as $line) {
                $amount = parse_money($line['amount']);
                $row = [
                    'student_id' => $line['student_id'] ?? $payment->student_id,
                    'fee_type_id' => $line['fee_type_id'] ?? null,
                    'description' => $line['description'] ?? null,
                    'amount' => $amount,
                ];

                if (! empty($line['invoice_item_id'])) {
                    $item = InvoiceItem::with('invoice')->lockForUpdate()->findOrFail($line['invoice_item_id']);
                    if ($item->invoice->voided_at) {
                        throw ValidationException::withMessages(['lines' => "Tagihan {$item->invoice->number} sudah dibatalkan."]);
                    }
                    if ($amount > $item->outstanding && empty($data['allow_overpay'])) {
                        throw ValidationException::withMessages([
                            'lines' => "Pembayaran untuk {$item->label} (".rupiah($amount).') melebihi sisa tagihan ('.rupiah($item->outstanding).').',
                        ]);
                    }
                    $row['invoice_item_id'] = $item->id;
                    $row['invoice_id'] = $item->invoice_id;
                    $row['student_id'] = $item->invoice->student_id;
                    $row['fee_type_id'] = $item->fee_type_id;
                    $row['description'] ??= $item->description;
                    $invoiceIds[$item->invoice_id] = true;

                    // Naikkan paid_amount sementara agar validasi baris berikutnya akurat.
                    $item->paid_amount += $amount;
                    $item->saveQuietly();
                }

                if (empty($row['fee_type_id'])) {
                    throw ValidationException::withMessages(['lines' => 'Jenis biaya wajib diisi untuk setiap baris pembayaran.']);
                }

                $payment->lines()->create($row);
                $total += $amount;
            }

            $payment->amount = $total;
            $payment->saveQuietly();

            foreach (array_keys($invoiceIds) as $id) {
                Invoice::find($id)?->refreshTotals();
            }

            return $payment->fresh('lines');
        });
    }

    public function void(Payment $payment, string $reason): void
    {
        if ($payment->voided_at) {
            return;
        }

        DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => Auth::id(),
            ]);
            $payment->bankTransactions()->update(['payment_id' => null]);

            foreach ($payment->lines()->whereNotNull('invoice_id')->pluck('invoice_id')->unique() as $id) {
                Invoice::find($id)?->refreshTotals();
            }
        });
    }

    /**
     * Bagi nominal ke item-item tagihan terbuka secara berurutan (tagihan tertua dulu).
     *
     * @param  \Illuminate\Support\Collection<int, InvoiceItem>  $items
     * @return array<int, int> invoice_item_id => amount
     */
    public static function autoAllocate(int $amount, $items): array
    {
        $alloc = [];
        foreach ($items as $item) {
            if ($amount <= 0) {
                break;
            }
            $take = min($amount, $item->outstanding);
            if ($take > 0) {
                $alloc[$item->id] = $take;
                $amount -= $take;
            }
        }

        return $alloc;
    }
}
