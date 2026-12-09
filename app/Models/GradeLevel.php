<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class GradeLevel extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }

    /** Kelas berikutnya menurut urutan (untuk kenaikan kelas). */
    public function next(): ?self
    {
        return static::where('is_active', true)
            ->where('sort_order', '>', $this->sort_order)
            ->orderBy('sort_order')->first();
    }

    public function auditLabel(): string
    {
        return 'Kelas '.$this->name;
    }
}
