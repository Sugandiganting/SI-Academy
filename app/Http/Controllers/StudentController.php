<?php

namespace App\Http\Controllers;

use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    protected function filtered(Request $request)
    {
        $status = $request->input('status', 'aktif');

        return Student::with(['gradeLevel', 'guardian'])
            ->search($request->input('q'))
            ->when($request->filled('grade'), fn ($q) => $q->where('students.grade_level_id', $request->integer('grade')))
            ->when($status !== 'semua', fn ($q) => $q->where('students.status', $status))
            ->leftJoin('grade_levels', 'grade_levels.id', '=', 'students.grade_level_id')
            ->select('students.*')
            ->orderBy('grade_levels.sort_order')->orderBy('students.name');
    }

    public function index(Request $request)
    {
        return view('students.index', [
            'students' => $this->filtered($request)->paginate(per_page(50))->withQueryString(),
            'grades' => GradeLevel::ordered()->get(),
            'status' => $request->input('status', 'aktif'),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn ($s) => [
            $s->nis, $s->nik, $s->name, $s->nickname, $s->gender, $s->birth_place, $s->birth_date?->format('Y-m-d'), $s->age,
            $s->nationality, $s->religion, $s->child_number, $s->siblings_count,
            $s->gradeLevel?->code, $s->status_label, $s->status_date?->format('Y-m-d'), $s->status_note,
            $s->guardian?->father_name, $s->guardian?->father_phone, $s->guardian?->father_email, $s->guardian?->father_occupation,
            $s->guardian?->mother_name, $s->guardian?->mother_phone, $s->guardian?->mother_email, $s->guardian?->mother_occupation,
            $s->guardian?->name, $s->guardian?->phone, $s->guardian?->email, $s->address,
            $s->allergies, $s->height_cm, $s->weight_kg, $s->head_circumference_cm, $s->emergency_contact, $s->emergency_relation,
            $s->enrolled_at?->format('Y-m-d'), $s->outstanding(),
        ])->all();

        return Excel::download('data-siswa-'.now()->format('Ymd').'.xlsx', [[
            'title' => 'Data Siswa',
            'heading' => [setting('school_name').' - Data Siswa', 'Dicetak '.now()->format('d/m/Y H:i')],
            'headers' => ['NIS', 'NIK', 'Nama', 'Panggilan', 'JK', 'Tempat Lahir', 'Tgl Lahir', 'Umur',
                'Kewarganegaraan', 'Agama', 'Anak ke-', 'Jml Saudara', 'Kelas', 'Status', 'Tgl Status', 'Ket. Status',
                'Nama Ayah', 'HP Ayah', 'Email Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 'HP Ibu', 'Email Ibu', 'Pekerjaan Ibu',
                'Kontak Tagihan', 'Telepon Tagihan', 'Email Tagihan', 'Alamat',
                'Alergi / Kesehatan', 'Tinggi (cm)', 'Berat (kg)', 'Lingkar Kepala (cm)', 'Kontak Darurat', 'Hubungan Kontak Darurat',
                'Tgl Masuk', 'Sisa Tagihan'],
            'rows' => $rows,
            'money' => [35],
        ]]);
    }

    public function create(Request $request)
    {
        $student = new Student([
            'status' => 'aktif',
            'guardian_id' => $request->integer('guardian_id') ?: null,
            'grade_level_id' => $request->integer('grade') ?: null,
            'enrolled_at' => now(),
        ]);

        return view('students.form', $this->formData($student));
    }

    public function store(Request $request)
    {
        $student = DB::transaction(function () use ($request) {
            $data = $this->validated($request);
            $data['guardian_id'] = $this->resolveGuardian($request, $data['guardian_id'] ?? null);

            return Student::create($data);
        });

        return redirect()->route('students.show', $student)->with('success', 'Data siswa berhasil disimpan.');
    }

    public function show(Student $student)
    {
        $student->load(['gradeLevel', 'guardian.students', 'classHistories.fromGrade', 'classHistories.toGrade', 'classHistories.academicYear']);
        $invoices = $student->invoices()->with(['academicYear', 'installments'])->latest('issue_date')->latest('id')->get();
        $payments = Payment::with('method')
            ->where(fn ($q) => $q->where('student_id', $student->id)
                ->orWhereHas('lines', fn ($l) => $l->where('student_id', $student->id)))
            ->latest('payment_date')->latest('id')->get();

        return view('students.show', compact('student', 'invoices', 'payments'));
    }

    public function edit(Student $student)
    {
        return view('students.form', $this->formData($student));
    }

    public function update(Request $request, Student $student)
    {
        DB::transaction(function () use ($request, $student) {
            $data = $this->validated($request, $student);
            $data['guardian_id'] = $this->resolveGuardian($request, $data['guardian_id'] ?? null);
            $student->update($data);
        });

        return redirect()->route('students.show', $student)->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        if ($student->invoices()->exists() || $student->paymentLines()->exists()) {
            return back()->with('error', 'Siswa sudah memiliki tagihan/pembayaran sehingga tidak bisa dihapus. Ubah statusnya (pindah/keluar) saja.');
        }
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Data siswa dihapus.');
    }

    protected function formData(Student $student): array
    {
        return [
            'student' => $student,
            'grades' => GradeLevel::ordered()->where('is_active', true)->get(),
            'guardian' => $student->guardian_id ? Guardian::find($student->guardian_id) : null,
        ];
    }

    protected function validated(Request $request, ?Student $student = null): array
    {
        $data = $request->validate([
            'nis' => ['nullable', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($student?->id)],
            'nik' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'religion' => ['nullable', 'string', 'max:30'],
            'child_number' => ['nullable', 'integer', 'min:1', 'max:20'],
            'siblings_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'head_circumference_cm' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'emergency_relation' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:255'],
            'nickname' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'grade_level_id' => ['nullable', 'exists:grade_levels,id'],
            'guardian_id' => ['nullable', 'exists:guardians,id'],
            'status' => ['required', Rule::in(array_keys(Student::STATUSES))],
            'status_date' => ['nullable', 'required_unless:status,aktif', 'date'],
            'status_note' => ['nullable', 'string', 'max:255'],
            'enrolled_at' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'new_father_name' => ['nullable', 'string', 'max:255'],
            'new_father_phone' => ['nullable', 'string', 'max:30'],
            'new_father_email' => ['nullable', 'email', 'max:255'],
            'new_mother_name' => ['nullable', 'string', 'max:255'],
            'new_mother_phone' => ['nullable', 'string', 'max:30'],
            'new_mother_email' => ['nullable', 'email', 'max:255'],
        ], [
            'status_date.required_unless' => 'Tanggal status wajib diisi bila status siswa lulus, tamat, pindah, atau keluar.',
        ], [
            'nis' => 'NIS', 'nik' => 'NIK', 'status' => 'status', 'child_number' => 'anak ke-', 'siblings_count' => 'jumlah saudara',
            'height_cm' => 'tinggi badan', 'weight_kg' => 'berat badan', 'head_circumference_cm' => 'lingkar kepala',
            'new_father_email' => 'email ayah', 'new_mother_email' => 'email ibu',
        ]);

        if ($data['status'] === 'aktif') {
            $data['status_date'] = null;
        }

        return collect($data)->reject(fn ($v, $k) => str_starts_with($k, 'new_'))->all();
    }

    protected function resolveGuardian(Request $request, $guardianId)
    {
        if ($request->input('guardian_mode') === 'new' && ($request->filled('new_father_name') || $request->filled('new_mother_name'))) {
            return Guardian::createFamily([
                'father_name' => $request->input('new_father_name'), 'father_phone' => $request->input('new_father_phone'),
                'father_email' => $request->input('new_father_email'),
                'mother_name' => $request->input('new_mother_name'), 'mother_phone' => $request->input('new_mother_phone'),
                'mother_email' => $request->input('new_mother_email'),
                'address' => $request->input('address'),
            ])->id;
        }

        return $guardianId;
    }

    // ---------- Impor siswa dari Excel ----------

    public const IMPORT_HEADERS = ['NIS', 'Nama Lengkap', 'Nama Panggilan', 'JK (L/P)', 'Tempat Lahir', 'Tanggal Lahir (dd/mm/yyyy)',
        'Kode Kelas', 'Nama Ayah', 'Nama Ibu', 'Nama Orang Tua (penanggung tagihan)', 'No. HP / WA', 'Email', 'Alamat', 'Tanggal Masuk'];

    public function importForm()
    {
        return view('students.import', ['headers' => self::IMPORT_HEADERS, 'grades' => GradeLevel::ordered()->get()]);
    }

    public function importTemplate()
    {
        return Excel::download('template-impor-siswa.xlsx', [[
            'title' => 'Siswa',
            'headers' => self::IMPORT_HEADERS,
            'rows' => [['2026001', 'Contoh Nama Siswa', 'Contoh', 'L', 'Denpasar', '15/03/2019', 'G1', 'Nama Ayah', 'Nama Ibu', 'Nama Ayah', '081234567890', 'ortu@email.com', 'Alamat', '15/07/2026']],
        ]]);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240']]);
        $rows = Excel::read($request->file('file')->getRealPath());
        array_shift($rows); // header

        $grades = GradeLevel::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtolower($code) => $id]);
        $created = 0;
        $updated = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $grades, &$created, &$updated, &$errors) {
            foreach ($rows as $i => $r) {
                $r = array_pad(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r), 14, null);
                [$nis, $name, $nick, $gender, $bplace, $bdate, $grade, $father, $mother, $gname, $phone, $email, $address, $enrolled] = $r;
                if (! $name) {
                    continue;
                }
                $line = $i + 2;
                $gradeId = $grade ? ($grades[strtolower((string) $grade)] ?? null) : null;
                if ($grade && ! $gradeId) {
                    $errors[] = "Baris {$line}: kode kelas '{$grade}' tidak dikenal.";
                }

                $guardianId = null;
                if ($gname || $father || $mother) {
                    $guardian = Guardian::where('name', $gname ?: collect([$father, $mother])->filter()->implode(' & '))
                        ->when($phone, fn ($q) => $q->where('phone', $phone))->first()
                        ?? Guardian::createFamily(['name' => $gname, 'phone' => $phone, 'email' => $email,
                            'father_name' => $father, 'mother_name' => $mother, 'address' => $address]);
                    $guardianId = $guardian->id;
                }

                $data = array_filter([
                    'name' => $name, 'nickname' => $nick, 'gender' => in_array(strtoupper((string) $gender), ['L', 'P']) ? strtoupper($gender) : null,
                    'birth_place' => $bplace, 'birth_date' => Excel::toDate($bdate), 'grade_level_id' => $gradeId,
                    'guardian_id' => $guardianId,
                    'address' => $address, 'enrolled_at' => Excel::toDate($enrolled),
                ], fn ($v) => $v !== null && $v !== '');

                $existing = $nis ? Student::where('nis', (string) $nis)->first() : Student::where('name', $name)->first();
                if ($existing) {
                    $existing->update($data);
                    $updated++;
                } else {
                    Student::create($data + ['nis' => $nis ? (string) $nis : null, 'status' => 'aktif']);
                    $created++;
                }
            }
        });

        $msg = "Impor selesai: {$created} siswa baru, {$updated} siswa diperbarui.";

        return redirect()->route('students.index')->with('success', $msg)
            ->with('warning', $errors ? implode('<br>', array_map('e', array_slice($errors, 0, 20))) : null);
    }
}
