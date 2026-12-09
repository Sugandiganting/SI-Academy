<?php

namespace Tests\Feature;

use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class FinanceTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('role', 'super_admin')->first();
        $this->actingAs($this->admin);
    }

    protected function fee(string $name): int
    {
        return FeeType::where('name', $name)->value('id');
    }

    protected function method(string $name = 'Transfer Bank BCA'): int
    {
        return PaymentMethod::where('name', $name)->value('id');
    }

    protected function student(array $attrs = []): Student
    {
        $guardian = Guardian::create(['name' => 'Bapak Uji', 'phone' => '081234567890', 'email' => 'ortu@example.com']);

        return Student::create($attrs + ['name' => 'Siswa Uji '.uniqid(), 'status' => 'aktif', 'guardian_id' => $guardian->id,
            'grade_level_id' => \App\Models\GradeLevel::where('code', 'G1')->value('id')]);
    }
}
