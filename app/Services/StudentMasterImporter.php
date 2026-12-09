<?php

namespace App\Services;

use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Student;
use App\Support\Excel;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Melengkapi data siswa & orang tua dari file master siswa sekolah (mis. "STUDENTS 2026.xlsx").
 *
 * - Kolom dikenali dari judulnya (Full Name, DOB, Father's Name, ...), urutan kolom bebas.
 * - Baris yang kolom namanya berlatar MERAH dianggap siswa pindah.
 * - Siswa dicocokkan dengan nama; bila nama di sistem lebih pendek (mis. tanpa nama belakang)
 *   dicocokkan dengan kelas yang sama. Siswa yang belum ada dibuat baru.
 * - Kakak-adik dikelompokkan menjadi satu data orang tua lewat no. HP / email / nama ayah+ibu yang sama.
 * - Aman dijalankan berulang: data yang sudah ada diperbarui, tidak dibuat ganda.
 */
class StudentMasterImporter
{
    /** judul kolom (dinormalkan) => kunci */
    protected const COLUMNS = [
        'class' => 'class', 'kelas' => 'class',
        'full name' => 'name', 'nama lengkap' => 'name',
        'nickname' => 'nickname', 'nama panggilan' => 'nickname',
        'dob' => 'dob', 'date of birth' => 'dob', 'tanggal lahir' => 'dob',
        'place of birth' => 'birth_place', 'tempat lahir' => 'birth_place',
        'nationality' => 'nationality', 'sex' => 'sex', 'gender' => 'sex', 'religion' => 'religion',
        'child number' => 'child_number', 'number of siblings' => 'siblings_count', 'allergies' => 'allergies',
        'fathers name' => 'father_name', 'fathers phone number' => 'father_phone', 'fathers occupation' => 'father_occupation',
        'fathers email' => 'father_email', 'fathers nik passport' => 'father_nik', 'fathers last education' => 'father_education',
        'fathers year of birth' => 'father_birth_year',
        'mothers name' => 'mother_name', 'mothers phone number' => 'mother_phone', 'mothers occupation' => 'mother_occupation',
        'mothers email' => 'mother_email', 'mothers nik passport' => 'mother_nik', 'mothers last education' => 'mother_education',
        'mothers year of birth' => 'mother_birth_year',
        'residential address' => 'address', 'address' => 'address', 'emergency' => 'emergency_contact', 'relation' => 'emergency_relation',
        'id number nik' => 'nik', 'nik' => 'nik', 'height cm' => 'height_cm', 'weight kg' => 'weight_kg',
        'head circumference cm' => 'head_circumference_cm',
    ];

    protected const RELIGION_MAP = [
        'hindu' => 'Hindu', 'hindhu' => 'Hindu', 'budha' => 'Buddha', 'buddha' => 'Buddha', 'buddhist' => 'Buddha',
        'katholik' => 'Katolik', 'katolik' => 'Katolik', 'catholic' => 'Katolik', 'kristen' => 'Kristen', 'protestan' => 'Kristen',
        'christian' => 'Kristen', 'islam' => 'Islam', 'muslim' => 'Islam', 'konghucu' => 'Konghucu',
    ];

    public array $stats = ['rows' => 0, 'updated' => 0, 'created' => 0, 'renamed' => 0, 'moved' => 0, 'families_created' => 0, 'families_updated' => 0];

    public array $log = [];

    public function run(string $path, bool $dryRun = false): array
    {
        $sheet = $this->findSheet($path);
        [$headerRow, $cols] = $this->mapHeader($sheet);
        $rows = $this->readRows($sheet, $headerRow, $cols);

        DB::beginTransaction();
        try {
            $students = $this->upsertStudents($rows);
            $this->linkFamilies($rows, $students);
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ['stats' => $this->stats, 'log' => $this->log];
    }

    // ------------------------------------------------------------------ baca file

    protected function findSheet(string $path): Worksheet
    {
        $book = IOFactory::load($path);
        foreach ($book->getAllSheets() as $sheet) {
            for ($r = 1; $r <= 10; $r++) {
                foreach ($sheet->getRowIterator($r, $r)->current()->getCellIterator() as $cell) {
                    if (in_array(self::norm((string) $cell->getValue()), ['full name', 'nama lengkap'], true)) {
                        return $sheet;
                    }
                }
            }
        }
        throw new \RuntimeException('Kolom "Full Name" tidak ditemukan di file ini.');
    }

    protected function mapHeader(Worksheet $sheet): array
    {
        for ($r = 1; $r <= 10; $r++) {
            $cols = [];
            foreach ($sheet->getRowIterator($r, $r)->current()->getCellIterator() as $cell) {
                $key = self::COLUMNS[self::norm((string) $cell->getValue())] ?? null;
                if ($key && ! isset($cols[$key])) {
                    $cols[$key] = $cell->getColumn();
                }
            }
            if (isset($cols['name'])) {
                return [$r, $cols];
            }
        }
        throw new \RuntimeException('Baris judul kolom tidak ditemukan.');
    }

    protected function readRows(Worksheet $sheet, int $headerRow, array $cols): array
    {
        $rows = [];
        for ($r = $headerRow + 1; $r <= $sheet->getHighestDataRow(); $r++) {
            $name = self::clean($sheet->getCell($cols['name'].$r)->getValue());
            if (! $name) {
                continue;
            }
            // baca warna sel nama lebih dulu (objek sel PhpSpreadsheet berganti saat sel lain diakses)
            $red = $this->isRed($sheet->getStyle($cols['name'].$r)->getFill());
            $raw = [];
            foreach ($cols as $key => $col) {
                $cell = $sheet->getCell($col.$r);
                $raw[$key] = $cell->isFormula() ? $cell->getCalculatedValue() : $cell->getValue();
            }
            $rows[] = $this->parseRow($r, $raw, $red);
        }
        $this->stats['rows'] = count($rows);

        return $rows;
    }

    protected function isRed(Fill $fill): bool
    {
        if ($fill->getFillType() === Fill::FILL_NONE || $fill->getFillType() === null) {
            return false;
        }
        $rgb = strtoupper($fill->getStartColor()->getRGB());
        [$r, $g, $b] = [hexdec(substr($rgb, 0, 2)), hexdec(substr($rgb, 2, 2)), hexdec(substr($rgb, 4, 2))];

        return $r >= 200 && $g <= 90 && $b <= 90;
    }

    protected function parseRow(int $line, array $v, bool $red): array
    {
        $name = self::clean($v['name']);
        $who = "Baris {$line} ({$name})";
        $row = ['line' => $line, 'red' => $red, 'name' => $name, 'class' => self::clean($v['class'] ?? null)];

        $row['nickname'] = self::clean($v['nickname'] ?? null);
        $row['birth_place'] = self::clean($v['birth_place'] ?? null);
        $row['address'] = self::clean($v['address'] ?? null);
        $row['emergency_relation'] = self::clean($v['emergency_relation'] ?? null);
        $row['emergency_contact'] = is_numeric($v['emergency_contact'] ?? null) ? $this->phone($v['emergency_contact'], $who, 'Kontak darurat') : self::clean($v['emergency_contact'] ?? null);

        $dob = Excel::toDate($v['dob'] ?? null);
        if (($v['dob'] ?? null) && ! $dob) {
            $this->warn("{$who}: tanggal lahir '{$v['dob']}' tidak terbaca, dikosongkan.");
        } elseif ($dob && $dob > now()->subYear()->toDateString()) {
            $this->warn("{$who}, kelas {$row['class']}: tanggal lahir {$dob} tidak masuk akal (umur < 1 tahun, salah ketik tahun?), dikosongkan.");
            $dob = null;
        }
        $row['birth_date'] = $dob;

        $sex = strtolower((string) self::clean($v['sex'] ?? null));
        $row['gender'] = match (true) {
            in_array($sex, ['male', 'm', 'l', 'laki-laki', 'laki laki', 'pria'], true) => 'L',
            in_array($sex, ['female', 'f', 'p', 'perempuan', 'wanita'], true) => 'P',
            default => null,
        };

        $nat = self::clean($v['nationality'] ?? null);
        $row['nationality'] = $nat && preg_match('/^indonesian?$/i', $nat) ? 'Indonesia' : $nat;
        $rel = self::clean($v['religion'] ?? null);
        $row['religion'] = $rel ? (self::RELIGION_MAP[strtolower($rel)] ?? ucfirst($rel)) : null;

        $row['child_number'] = self::int($v['child_number'] ?? null, 1, 20);
        $row['siblings_count'] = self::int($v['siblings_count'] ?? null, 0, 20);
        $allergy = self::clean($v['allergies'] ?? null);
        $row['allergies'] = in_array($allergy, ['-', '–', 'tidak ada', 'none', 'no'], true) ? null : $allergy;
        foreach (['height_cm', 'weight_kg', 'head_circumference_cm'] as $k) {
            $row[$k] = self::decimal($v[$k] ?? null);
        }
        $row['nik'] = $this->idNumber($v['nik'] ?? null, $who, 'NIK siswa');

        foreach (['father' => 'ayah', 'mother' => 'ibu'] as $p => $label) {
            $row["{$p}_name"] = self::clean($v["{$p}_name"] ?? null);
            if ($row["{$p}_name"] && self::nameKey($row["{$p}_name"]) === self::nameKey($name)) {
                $this->warn("{$who}: nama {$label} sama dengan nama siswa (salah isi?). Mohon dicek.");
            }
            $row["{$p}_phone"] = $this->phone($v["{$p}_phone"] ?? null, $who, "HP {$label}");
            $row["{$p}_occupation"] = self::clean($v["{$p}_occupation"] ?? null);
            $row["{$p}_nik"] = $this->idNumber($v["{$p}_nik"] ?? null, $who, "NIK {$label}");
            $email = strtolower((string) self::clean($v["{$p}_email"] ?? null));
            if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->warn("{$who}: email {$label} '{$email}' tidak valid, dilewati.");
                $email = '';
            }
            $row["{$p}_email"] = $email ?: null;
            $edu = $v["{$p}_education"] ?? null;
            if (is_numeric($edu)) {
                $this->warn("{$who}: pendidikan {$label} berisi angka '{$edu}' (salah kolom?), dikosongkan.");
                $edu = null;
            }
            $row["{$p}_education"] = self::clean($edu);
            $year = self::int($v["{$p}_birth_year"] ?? null, 1900, (int) now()->year);
            if (($v["{$p}_birth_year"] ?? null) && ! $year) {
                $this->warn("{$who}: tahun lahir {$label} '{$v["{$p}_birth_year"]}' tidak valid, dikosongkan.");
            }
            $row["{$p}_birth_year"] = $year;
        }

        return $row;
    }

    // ------------------------------------------------------------------ simpan siswa

    protected function upsertStudents(array $rows): array
    {
        $grades = GradeLevel::all();
        $gradeId = function (?string $code) use ($grades) {
            $c = strtolower((string) $code);
            $c = ['pg' => 'playgroup', 'prek' => 'pre-k', 'pre k' => 'pre-k'][$c] ?? $c;

            return $grades->first(fn ($g) => strtolower($g->code) === $c || strtolower($g->name) === $c)?->id;
        };

        $all = Student::all();
        $byName = $all->groupBy(fn ($s) => self::nameKey($s->name));
        $taken = [];
        $result = [];

        // 1) cocok persis dulu, 2) lalu nama sistem yang lebih pendek di kelas yang sama
        $matches = [];
        foreach ($rows as $i => $row) {
            $hit = ($byName[self::nameKey($row['name'])] ?? collect())->first(fn ($s) => ! isset($taken[$s->id]));
            if ($hit) {
                $matches[$i] = $hit;
                $taken[$hit->id] = true;
            }
        }
        foreach ($rows as $i => $row) {
            if (isset($matches[$i])) {
                continue;
            }
            $tokens = self::tokens($row['name']);
            $gid = $gradeId($row['class']);
            $cands = $all->filter(fn ($s) => ! isset($taken[$s->id]) && $s->grade_level_id === $gid
                && count(self::tokens($s->name)) >= 2 && ! array_diff(self::tokens($s->name), $tokens));
            if ($cands->count() === 1) {
                $matches[$i] = $cands->first();
                $taken[$cands->first()->id] = true;
            }
        }

        foreach ($rows as $i => $row) {
            $gid = $gradeId($row['class']);
            if ($row['class'] && ! $gid) {
                $this->warn("Baris {$row['line']} ({$row['name']}): kelas '{$row['class']}' tidak dikenal.");
            }
            $data = array_filter(collect($row)->only(['nickname', 'gender', 'birth_place', 'birth_date', 'nationality', 'religion',
                'child_number', 'siblings_count', 'nik', 'address', 'allergies', 'height_cm', 'weight_kg', 'head_circumference_cm',
                'emergency_contact', 'emergency_relation'])->all(), fn ($v) => $v !== null && $v !== '');

            $student = $matches[$i] ?? null;
            if ($student) {
                if (self::nameKey($student->name) !== self::nameKey($row['name']) || (str_contains($row['name'], '-') && ! str_contains($student->name, '-'))) {
                    $this->warn("Nama dilengkapi: '{$student->name}' menjadi '{$row['name']}'.");
                    $data['name'] = $row['name'];
                    $this->stats['renamed']++;
                }
                if ($gid && $student->grade_level_id && $student->grade_level_id !== $gid) {
                    $this->warn("{$row['name']}: kelas di file ({$row['class']}) berbeda dengan di sistem; kelas di sistem tidak diubah.");
                } elseif ($gid && ! $student->grade_level_id) {
                    $data['grade_level_id'] = $gid;
                }
                if ($row['red'] && $student->status === 'aktif') {
                    $data += ['status' => 'pindah', 'status_note' => 'Ditandai pindah (merah) di data master siswa; tanggal pindah belum diisi'];
                    $this->stats['moved']++;
                    if ($student->outstanding() > 0) {
                        $this->warn("{$row['name']}: ditandai pindah tetapi masih punya sisa tagihan ".rupiah($student->outstanding()).'.');
                    }
                }
                $student->update($data);
                $this->stats['updated']++;
            } else {
                $student = Student::create($data + [
                    'name' => $row['name'], 'grade_level_id' => $gid,
                    'status' => $row['red'] ? 'pindah' : 'aktif',
                    'status_note' => $row['red'] ? 'Ditandai pindah (merah) di data master siswa; tanggal pindah belum diisi' : null,
                    'import_ref' => 'STU-'.$row['line'],
                ]);
                $this->stats['created']++;
                if (! $row['red']) {
                    $this->warn("Siswa aktif baru ditambahkan: {$row['name']} ({$row['class']}) — belum punya tagihan.");
                }
            }
            $result[$i] = $student;
        }

        return $result;
    }

    // ------------------------------------------------------------------ keluarga / orang tua

    protected function linkFamilies(array $rows, array $students): void
    {
        // union-find: baris dengan no. HP / email / pasangan nama ayah+ibu yang sama = satu keluarga
        $parent = array_keys($rows);
        $find = function ($i) use (&$parent, &$find) {
            return $parent[$i] === $i ? $i : ($parent[$i] = $find($parent[$i]));
        };
        $owner = [];
        foreach ($rows as $i => $row) {
            $keys = [];
            foreach (['father', 'mother'] as $p) {
                $digits = self::phoneKey($row["{$p}_phone"]);
                if (strlen($digits) >= 8) {
                    $keys[] = 'p:'.$digits;
                }
                if ($row["{$p}_email"]) {
                    $keys[] = 'e:'.$row["{$p}_email"];
                }
            }
            if ($row['father_name'] && $row['mother_name']) {
                $keys[] = 'n:'.self::nameKey($row['father_name']).'|'.self::nameKey($row['mother_name']);
            }
            foreach ($keys as $k) {
                if (isset($owner[$k])) {
                    $parent[$find($i)] = $find($owner[$k]);
                } else {
                    $owner[$k] = $i;
                }
            }
        }
        $groups = [];
        foreach ($rows as $i => $row) {
            if ($row['father_name'] || $row['mother_name'] || $row['father_phone'] || $row['mother_phone']) {
                $groups[$find($i)][] = $i;
            }
        }

        $fields = ['father_name', 'father_phone', 'father_email', 'father_occupation', 'father_nik', 'father_education', 'father_birth_year',
            'mother_name', 'mother_phone', 'mother_email', 'mother_occupation', 'mother_nik', 'mother_education', 'mother_birth_year', 'address'];

        foreach ($groups as $members) {
            $info = [];
            foreach ($fields as $f) {
                foreach ($members as $i) {
                    if (($rows[$i][$f] ?? null) !== null && $rows[$i][$f] !== '') {
                        $info[$f] = $rows[$i][$f];
                        break;
                    }
                }
            }
            $existing = collect($members)->map(fn ($i) => $students[$i]->guardian_id)->filter()->unique();
            if ($existing->count() > 1) {
                $this->warn('Saudara '.collect($members)->map(fn ($i) => $students[$i]->name)->implode(', ').' terhubung ke data orang tua berbeda; disatukan ke yang pertama.');
            }
            $guardian = $existing->isNotEmpty() ? Guardian::find($existing->first()) : null;
            if ($guardian) {
                // lengkapi kolom yang masih kosong saja (data yang sudah diubah manual tetap dipakai)
                $fill = collect($info)->filter(fn ($v, $f) => blank($guardian->{$f}))->all();
                $fill += collect(Guardian::createFamilyDefaults($info + $guardian->only(['name', 'phone', 'phone2', 'email', 'relation'])))
                    ->only(['name', 'phone', 'phone2', 'email', 'relation'])->filter(fn ($v, $f) => blank($guardian->{$f}))->all();
                if ($fill) {
                    $guardian->update($fill);
                }
                $this->stats['families_updated']++;
            } else {
                $guardian = Guardian::createFamily($info);
                $this->stats['families_created']++;
            }
            foreach ($members as $i) {
                if ($students[$i]->guardian_id !== $guardian->id) {
                    $students[$i]->update(['guardian_id' => $guardian->id]);
                }
            }
        }
    }

    // ------------------------------------------------------------------ bantuan

    protected function phone($v, string $who, string $label): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v) && ! is_string($v)) {
            $digits = sprintf('%.0f', $v);
            $fixed = str_starts_with($digits, '8') ? '0'.$digits : '+'.$digits;
            $this->warn("{$who}: {$label} tersimpan sebagai angka di Excel ({$digits}), dibaca sebagai {$fixed}. Mohon dicek.");

            return $fixed;
        }

        return self::clean((string) $v);
    }

    protected function idNumber($v, string $who, string $label): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v) && ! is_string($v)) {
            $s = sprintf('%.0f', $v);
            if (strlen($s) >= 15) {
                $this->warn("{$who}: {$label} {$s} tersimpan sebagai angka di Excel; angka sepanjang ini bisa terpotong/berubah digit terakhirnya. Mohon dicek.");
            }

            return $s;
        }
        $s = preg_replace('/\s+/', '', (string) $v);

        return $s === '' || $s === '-' ? null : $s;
    }

    protected function warn(string $msg): void
    {
        $this->log[] = $msg;
    }

    protected static function clean($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = trim(preg_replace('/[ \t]+/', ' ', str_replace("\r", '', (string) $v)));

        return $s === '' ? null : $s;
    }

    protected static function norm(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', strtolower(str_replace(["'", '’'], '', $s)))));
    }

    protected static function nameKey(?string $s): string
    {
        return implode(' ', self::tokens($s));
    }

    protected static function tokens(?string $s): array
    {
        return array_values(array_filter(explode(' ', self::norm((string) $s))));
    }

    protected static function phoneKey(?string $p): string
    {
        $d = preg_replace('/\D+/', '', (string) $p);

        return str_starts_with($d, '62') ? '0'.substr($d, 2) : $d;
    }

    protected static function int($v, int $min, int $max): ?int
    {
        if ($v === null || $v === '' || ! is_numeric(trim((string) $v))) {
            return null;
        }
        $n = (int) round((float) trim((string) $v));

        return $n >= $min && $n <= $max ? $n : null;
    }

    protected static function decimal($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = str_replace(',', '.', trim((string) $v));

        return is_numeric($s) ? round((float) $s, 2) : null;
    }
}
