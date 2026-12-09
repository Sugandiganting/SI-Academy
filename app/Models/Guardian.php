<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Guardian extends Model
{
    use Auditable;

    protected $guarded = [];

    public function students()
    {
        return $this->hasMany(Student::class)->orderBy('name');
    }

    public function invoices()
    {
        return $this->hasManyThrough(Invoice::class, Student::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }

    public function outstanding(): int
    {
        return (int) Invoice::whereIn('student_id', $this->students()->pluck('id'))
            ->open()->sum(\DB::raw('total_amount - paid_amount'));
    }

    /** Nomor WA dalam format internasional (62...). */
    public function whatsappNumber(): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $this->phone);
        if ($n === '') {
            return null;
        }
        if (str_starts_with($n, '0')) {
            $n = '62'.substr($n, 1);
        } elseif (str_starts_with($n, '8')) {
            $n = '62'.$n;
        }

        return $n;
    }

    public function auditLabel(): string
    {
        return 'Orang tua '.$this->name;
    }
}
