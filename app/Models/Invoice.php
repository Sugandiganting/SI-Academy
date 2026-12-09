<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use Auditable;

    public const STATUSES = [
        'belum_bayar' => 'Belum bayar',
        'sebagian' => 'Dibayar sebagian',
        'lunas' => 'Lunas',
        'batal' => 'Dibatalkan',
    ];

    public const STATUS_COLORS = [
        'belum_bayar' => 'danger',
        'sebagian' => 'warning',
        'lunas' => 'success',
        'batal' => 'secondary',
    ];

    public const SCHEMES = ['Per Tahun', 'Per Term', 'Per Bulan', 'Full Package', 'Sekali Bayar', 'Special Discount', 'Scholarship'];

    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'voided_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeLevel()
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function installments()
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }

    public function paymentLines()
    {
        return $this->hasMany(PaymentLine::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Tagihan yang masih punya sisa (tidak lunas & tidak batal). */
    public function scopeOpen($q)
    {
        return $q->whereNull('voided_at')->whereColumn('paid_amount', '<', 'total_amount');
    }

    public function scopeNotVoided($q)
    {
        return $q->whereNull('voided_at');
    }

    public function getOutstandingAttribute(): int
    {
        return $this->voided_at ? 0 : max(0, (int) $this->total_amount - (int) $this->paid_amount);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isOverdue(): bool
    {
        return $this->outstanding > 0 && $this->nextDueDate()?->isPast();
    }

    /** Hitung ulang nilai item, total, terbayar, dan status. */
    public function refreshTotals(): void
    {
        $this->load('items');
        $paidByItem = PaymentLine::query()
            ->whereIn('invoice_item_id', $this->items->pluck('id'))
            ->whereHas('payment', fn ($q) => $q->whereNull('voided_at'))
            ->selectRaw('invoice_item_id, SUM(amount) as total')
            ->groupBy('invoice_item_id')
            ->pluck('total', 'invoice_item_id');

        $total = 0;
        $paid = 0;
        foreach ($this->items as $item) {
            $item->paid_amount = (int) ($paidByItem[$item->id] ?? 0);
            if ($item->isDirty()) {
                $item->saveQuietly();
            }
            $total += (int) $item->amount;
            $paid += $item->paid_amount;
        }

        // Pembayaran langsung ke tagihan tanpa item tertentu (jarang, tetap dihitung).
        $paid += (int) PaymentLine::where('invoice_id', $this->id)->whereNull('invoice_item_id')
            ->whereHas('payment', fn ($q) => $q->whereNull('voided_at'))->sum('amount');

        $this->total_amount = $total;
        $this->paid_amount = $paid;
        $this->status = $this->voided_at ? 'batal'
            : ($paid <= 0 ? 'belum_bayar' : ($paid >= $total ? 'lunas' : 'sebagian'));
        $this->save();
    }

    /**
     * Jadwal cicilan dengan status masing-masing.
     * Pembayaran dianggap melunasi cicilan secara berurutan (cicilan pertama dulu).
     */
    public function installmentSchedule(): array
    {
        $remainingPaid = (int) $this->paid_amount;
        $rows = [];
        foreach ($this->installments as $ins) {
            $covered = min($remainingPaid, (int) $ins->amount);
            $remainingPaid -= $covered;
            $rows[] = [
                'installment' => $ins,
                'paid' => $covered,
                'outstanding' => (int) $ins->amount - $covered,
                'status' => $covered >= $ins->amount ? 'lunas' : ($covered > 0 ? 'sebagian' : 'belum_bayar'),
                'overdue' => $covered < $ins->amount && $ins->due_date && $ins->due_date->isPast(),
            ];
        }

        return $rows;
    }

    public function nextDueDate()
    {
        foreach ($this->installmentSchedule() as $row) {
            if ($row['outstanding'] > 0) {
                return $row['installment']->due_date;
            }
        }

        return $this->due_date;
    }

    /** Jumlah yang sudah jatuh tempo tapi belum dibayar (per hari ini). */
    public function overdueAmount(): int
    {
        if ($this->voided_at) {
            return 0;
        }
        if ($this->installments->isEmpty()) {
            return $this->due_date && $this->due_date->isPast() ? $this->outstanding : 0;
        }

        return collect($this->installmentSchedule())->where('overdue', true)->sum('outstanding');
    }

    public function auditLabel(): string
    {
        return 'Tagihan '.$this->number;
    }
}
