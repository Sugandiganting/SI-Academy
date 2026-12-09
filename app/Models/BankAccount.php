<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'opening_date' => 'date'];

    public function transactions()
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function paymentMethods()
    {
        return $this->hasMany(PaymentMethod::class);
    }

    public function balance(): int
    {
        return (int) ($this->opening_balance
            + $this->transactions()->sum('amount_in')
            - $this->transactions()->sum('amount_out'));
    }

    public function getLabelAttribute(): string
    {
        return trim($this->name.' '.($this->account_number ? '- '.$this->account_number : ''));
    }

    public function auditLabel(): string
    {
        return 'Rekening '.$this->name;
    }
}
