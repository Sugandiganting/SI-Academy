<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Guardian extends Model
{
    use Auditable;

    protected $guarded = [];

    public const EDUCATIONS = ['SD', 'SLTP', 'SLTA', 'D1', 'D2', 'D3', 'Diploma', 'S1', 'S2', 'S3', 'Lainnya'];

    /** Isian data ayah/ibu: kolom => label */
    public const PARENT_FIELDS = [
        'name' => 'Nama', 'phone' => 'No. HP / WA', 'email' => 'Email', 'occupation' => 'Pekerjaan',
        'nik' => 'NIK / Paspor', 'education' => 'Pendidikan Terakhir', 'birth_year' => 'Tahun Lahir',
    ];

    protected $casts = ['father_birth_year' => 'integer', 'mother_birth_year' => 'integer'];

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

    /**
     * Buat data keluarga dari isian ayah/ibu. Kontak tagihan (name/phone/email) diisi otomatis
     * bila kosong: nama = "Ayah & Ibu", telepon & email = milik ibu, bila kosong milik ayah.
     */
    public static function createFamily(array $data): self
    {
        return static::create(static::createFamilyDefaults($data));
    }

    /** Lengkapi nama/telepon/email kontak tagihan dari data ayah & ibu (hanya yang kosong). */
    public static function createFamilyDefaults(array $data): array
    {
        $data = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
        $data['name'] = ($data['name'] ?? null) ?: (collect([$data['father_name'] ?? null, $data['mother_name'] ?? null])->filter()->implode(' & ') ?: 'Orang Tua');
        $data['relation'] = ($data['relation'] ?? null) ?: (($data['father_name'] ?? null) && ($data['mother_name'] ?? null) ? 'Ayah & Ibu' : null);
        $data['phone'] = ($data['phone'] ?? null) ?: (($data['mother_phone'] ?? null) ?: ($data['father_phone'] ?? null));
        $other = collect([$data['mother_phone'] ?? null, $data['father_phone'] ?? null])->filter()->reject(fn ($p) => $p === $data['phone'])->first();
        $data['phone2'] = ($data['phone2'] ?? null) ?: $other;
        $data['email'] = ($data['email'] ?? null) ?: (($data['mother_email'] ?? null) ?: ($data['father_email'] ?? null));

        return $data;
    }

    /** Semua email keluarga (kontak tagihan, ayah, ibu) tanpa duplikat. */
    public function contactEmails(): array
    {
        return collect([$this->email, $this->father_email, $this->mother_email])
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values()->all();
    }

    /** Nama ayah & ibu untuk ditampilkan, mis. "Budi & Sari". */
    public function parentNames(): string
    {
        return collect([$this->father_name, $this->mother_name])->filter()->implode(' & ') ?: $this->name;
    }

    /** Nomor WA dalam format internasional (62...). */
    public function whatsappNumber(?string $phone = null): ?string
    {
        $n = preg_replace('/\D+/', '', (string) ($phone ?? $this->phone));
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
