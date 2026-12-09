<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'service_date' => 'date',
        'quantity' => 'float',
        'discount_percent' => 'float',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function getGrossAttribute(): int
    {
        return (int) round($this->quantity * $this->unit_price);
    }

    public function getOutstandingAttribute(): int
    {
        return max(0, (int) $this->amount - (int) $this->paid_amount);
    }

    public function getLabelAttribute(): string
    {
        return $this->feeType?->name.($this->description ? ' - '.$this->description : '');
    }

    /** Hitung diskon & nilai bersih dari qty, harga, dan persen diskon. */
    public static function compute(float $qty, int $unitPrice, float $discountPercent, ?int $discountAmount = null): array
    {
        $gross = (int) round($qty * $unitPrice);
        $disc = $discountAmount ?? (int) round($gross * $discountPercent / 100);
        $disc = max(0, min($gross, $disc));

        return ['gross' => $gross, 'discount_amount' => $disc, 'amount' => $gross - $disc];
    }
}
