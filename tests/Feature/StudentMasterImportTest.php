<?php

namespace Tests\Feature;

use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\StudentMasterImporter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentMasterImportTest extends FinanceTestCase
{
    protected function makeFile(): string
    {
        $book = new Spreadsheet;
        $sh = $book->getActiveSheet();
        $sh->setCellValue('A1', 'STUDENTS 2026');
        $sh->fromArray(['No', 'Class', 'Full Name', 'Nickname', 'DOB', 'Place of Birth', 'Nationality', 'Sex', 'Religion',
            "Father's Name", "Father's Phone Number", "Mother's Name", "Mother's Phone Number", "Mother's Email", 'Allergies', 'Height (cm)'], null, 'A2');
        $rows = [
            [1, 'G1', 'Budi Santoso Wijaya', 'Budi', '10-Mei-2019', 'Denpasar', 'Indonesian', 'Male', 'Hindhu', 'Agus Wijaya', '0811111111', 'Sari Dewi', '0822222222', 'sari@example.com', '-', '115.5'],
            [2, 'G3', 'Citra Wijaya', 'Citra', '2017-02-01', 'Denpasar', 'Indonesia', 'Female ', 'Hindu', 'Agus Wijaya', '0811111111', 'Sari Dewi', null, null, 'Udang', null],
            [3, 'G2', 'Dodi Pindahan', 'Dodi', '2018-03-03', 'Bandung', 'Indonesia', 'Male', 'Islam', 'Eko', null, 'Fani', 812345678, null, null, null],
        ];
        $sh->fromArray($rows, null, 'A3');
        $sh->getStyle('C5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FF0000');
        $path = tempnam(sys_get_temp_dir(), 'stu').'.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }

    public function test_master_file_completes_students_groups_siblings_and_marks_moved(): void
    {
        // siswa yang sudah ada dengan nama lebih pendek di kelas yang sama
        $existing = Student::create(['name' => 'Budi Santoso', 'status' => 'aktif', 'grade_level_id' => GradeLevel::where('code', 'G1')->value('id')]);

        $path = $this->makeFile();
        $res = app(StudentMasterImporter::class)->run($path);

        $budi = $existing->fresh();
        $this->assertSame('Budi Santoso Wijaya', $budi->name);
        $this->assertSame('2019-05-10', $budi->birth_date->toDateString());
        $this->assertSame('L', $budi->gender);
        $this->assertSame('Hindu', $budi->religion);
        $this->assertSame('Indonesia', $budi->nationality);
        $this->assertNull($budi->allergies);
        $this->assertSame(115.5, $budi->height_cm);

        $citra = Student::where('name', 'Citra Wijaya')->first();
        $this->assertSame('aktif', $citra->status);
        $this->assertSame($budi->guardian_id, $citra->guardian_id, 'kakak-adik satu data orang tua');

        $g = Guardian::find($budi->guardian_id);
        $this->assertSame('Agus Wijaya & Sari Dewi', $g->name);
        $this->assertSame('0822222222', $g->phone, 'kontak tagihan memakai HP ibu');
        $this->assertSame(['sari@example.com'], $g->contactEmails());

        $dodi = Student::where('name', 'Dodi Pindahan')->first();
        $this->assertSame('pindah', $dodi->status);
        $this->assertSame('0812345678', $dodi->guardian->mother_phone);

        $this->assertSame(['rows' => 3, 'updated' => 1, 'created' => 2], array_intersect_key($res['stats'], array_flip(['rows', 'updated', 'created'])));

        // dijalankan ulang: tidak ada data ganda
        $again = (new StudentMasterImporter)->run($path);
        $this->assertSame(0, $again['stats']['created']);
        $this->assertSame(0, $again['stats']['families_created']);
        $this->assertSame(3, Student::count());
        $this->assertSame(2, Guardian::count());
    }

    public function test_guardian_pages_show_both_parents(): void
    {
        $g = Guardian::createFamily(['father_name' => 'Ayah Uji', 'mother_name' => 'Ibu Uji', 'father_email' => 'a@example.com', 'mother_email' => 'b@example.com']);
        $this->get(route('guardians.show', $g))->assertOk()->assertSee('Ayah Uji')->assertSee('Ibu Uji');
        $this->get(route('guardians.edit', $g))->assertOk();
        $this->put(route('guardians.update', $g), ['name' => 'Keluarga Uji', 'father_name' => 'Ayah Uji', 'father_birth_year' => 1985,
            'mother_name' => 'Ibu Uji', 'mother_education' => 'S1'])->assertRedirect();
        $this->assertSame(1985, $g->fresh()->father_birth_year);
        $this->get(route('guardians.index', ['q' => 'Ibu Uji']))->assertOk()->assertSee('Ayah Uji');
    }
}
