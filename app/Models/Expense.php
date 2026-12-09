<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'voided_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bankTransactions()
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function scopeValid($q)
    {
        return $q->whereNull('voided_at');
    }

    public function auditLabel(): string
    {
        return 'Pengeluaran '.$this->number;
    }
}
