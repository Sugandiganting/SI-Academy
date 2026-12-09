<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassHistory extends Model
{
    public const ACTIONS = [
        'naik' => 'Naik kelas',
        'tinggal' => 'Tinggal kelas',
        'pindah_kelas' => 'Pindah kelas',
        'lulus' => 'Lulus',
        'tamat' => 'Tamat',
    ];

    protected $guarded = [];

    protected $casts = ['action_date' => 'date'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function fromGrade()
    {
        return $this->belongsTo(GradeLevel::class, 'from_grade_level_id');
    }

    public function toGrade()
    {
        return $this->belongsTo(GradeLevel::class, 'to_grade_level_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
