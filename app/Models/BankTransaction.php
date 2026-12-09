<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['transaction_date' => 'date'];

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function isMatched(): bool
    {
        return $this->payment_id || $this->expense_id || $this->match_note;
    }

    public static function makeFingerprint(int $accountId, string $date, string $desc, int $in, int $out): string
    {
        return hash('sha256', implode('|', [$accountId, $date, mb_strtolower(trim($desc)), $in, $out]));
    }

    public function auditLabel(): string
    {
        return 'Mutasi bank #'.$this->id;
    }
}
