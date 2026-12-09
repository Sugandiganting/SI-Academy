<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use Auditable;

    public const STATUSES = [
        'aktif' => 'Aktif',
        'lulus' => 'Lulus',
        'tamat' => 'Tamat',
        'pindah' => 'Pindah',
        'keluar' => 'Keluar',
    ];

    public const STATUS_COLORS = [
        'aktif' => 'success',
        'lulus' => 'primary',
        'tamat' => 'info',
        'pindah' => 'warning',
        'keluar' => 'secondary',
    ];

    protected $guarded = [];

    public const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];

    protected $casts = [
        'child_number' => 'integer',
        'siblings_count' => 'integer',
        'height_cm' => 'float',
        'weight_kg' => 'float',
        'head_circumference_cm' => 'float',
        'birth_date' => 'date',
        'status_date' => 'date',
        'enrolled_at' => 'date',
    ];

    public function guardian()
    {
        return $this->belongsTo(Guardian::class);
    }

    public function gradeLevel()
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function paymentLines()
    {
        return $this->hasMany(PaymentLine::class);
    }

    public function classHistories()
    {
        return $this->hasMany(ClassHistory::class)->latest('action_date')->latest('id');
    }

    public function scopeActive($q)
    {
        return $q->where($q->qualifyColumn('status'), 'aktif');
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }

        return $q->where(function ($w) use ($term) {
            $w->where('students.name', 'like', "%{$term}%")
                ->orWhere('students.nickname', 'like', "%{$term}%")
                ->orWhere('students.nis', 'like', "%{$term}%")
                ->orWhere('students.nik', 'like', "%{$term}%");
        });
    }

    /** Umur dihitung otomatis dari tanggal lahir. */
    public function getAgeAttribute(): ?string
    {
        if (! $this->birth_date) {
            return null;
        }
        $diff = $this->birth_date->diff(now());

        return $diff->y.' th '.$diff->m.' bln';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name.($this->gradeLevel ? ' ('.$this->gradeLevel->code.')' : '');
    }

    public function outstanding(): int
    {
        return (int) $this->invoices()->open()->sum(\DB::raw('total_amount - paid_amount'));
    }

    public function auditLabel(): string
    {
        return 'Siswa '.$this->name;
    }
}
