<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public static function active(): ?self
    {
        return static::where('is_active', true)->first()
            ?? static::orderByDesc('start_date')->first();
    }

    public function forDate($date): ?self
    {
        return static::whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->first();
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function auditLabel(): string
    {
        return 'Tahun ajaran '.$this->name;
    }
}
