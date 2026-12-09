<?php

namespace Tests\Feature;

use App\Models\GradeLevel;
use App\Models\Student;

class StudentAndPromotionTest extends FinanceTestCase
{
    public function test_create_student_with_new_guardian_and_age(): void
    {
        $this->post(route('students.store'), [
            'nis' => '2026001', 'name' => 'Ayu Lestari', 'birth_date' => now()->subYears(7)->subMonths(3)->toDateString(),
            'grade_level_id' => GradeLevel::where('code', 'G1')->value('id'), 'status' => 'aktif',
            'guardian_mode' => 'new', 'new_mother_name' => 'Made Lestari', 'new_mother_phone' => '0812 3456 7890',
            'new_father_name' => 'Ketut Lestari', 'nik' => '5171010101190001', 'religion' => 'Hindu', 'allergies' => 'Kacang',
        ])->assertRedirect();

        $s = Student::where('nis', '2026001')->first();
        $this->assertSame('Ketut Lestari & Made Lestari', $s->guardian->name);
        $this->assertSame('Made Lestari', $s->guardian->mother_name);
        $this->assertSame('Kacang', $s->allergies);
        $this->assertSame('7 th 3 bln', $s->age);
        $this->assertSame('6281234567890', $s->guardian->whatsappNumber());
    }

    public function test_non_active_status_requires_date(): void
    {
        $s = $this->student();
        $this->put(route('students.update', $s), ['name' => $s->name, 'status' => 'pindah'])->assertSessionHasErrors('status_date');
        $this->put(route('students.update', $s), ['name' => $s->name, 'status' => 'pindah', 'status_date' => '2026-12-01', 'status_note' => 'Pindah ke Jakarta'])->assertSessionHasNoErrors();
        $this->assertSame('pindah', $s->fresh()->status);
    }

    public function test_promotion_only_moves_checked_students(): void
    {
        $g1 = GradeLevel::where('code', 'G1')->first();
        $g2 = GradeLevel::where('code', 'G2')->first();
        $a = $this->student();
        $b = $this->student();

        $this->post(route('promotion.store'), [
            'from_grade_id' => $g1->id, 'action' => 'naik', 'to_grade_id' => $g2->id,
            'action_date' => '2027-06-30', 'students' => [$a->id],
        ])->assertRedirect();

        $this->assertSame($g2->id, $a->fresh()->grade_level_id);
        $this->assertSame($g1->id, $b->fresh()->grade_level_id);
        $this->assertSame(1, $a->classHistories()->count());
    }

    public function test_graduation_sets_status_and_date(): void
    {
        $g12 = GradeLevel::where('code', 'G12')->first();
        $s = $this->student(['grade_level_id' => $g12->id]);
        $this->post(route('promotion.store'), ['from_grade_id' => $g12->id, 'action' => 'lulus', 'action_date' => '2027-06-20', 'students' => [$s->id]]);
        $s->refresh();
        $this->assertSame('lulus', $s->status);
        $this->assertSame('2027-06-20', $s->status_date->toDateString());
    }
}
