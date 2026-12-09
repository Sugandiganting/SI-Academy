<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'payment_date' => 'date',
        'voided_at' => 'datetime',
    ];

    public function lines()
    {
        return $this->hasMany(PaymentLine::class)->orderBy('id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian()
    {
        return $this->belongsTo(Guardian::class);
    }

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function bankTransactions()
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function scopeValid($q)
    {
        return $q->whereNull('voided_at');
    }

    public function getPayerAttribute(): string
    {
        return $this->payer_name
            ?: ($this->guardian?->name ?: ($this->student?->name ?: '-'));
    }

    /** Nama-nama siswa yang tercakup di pembayaran ini. */
    public function studentNames(): string
    {
        $names = $this->lines->pluck('student.name')->filter()->unique();
        if ($names->isEmpty() && $this->student) {
            $names = collect([$this->student->name]);
        }

        return $names->implode(', ');
    }

    public function auditLabel(): string
    {
        return 'Pembayaran '.$this->receipt_no;
    }
}
