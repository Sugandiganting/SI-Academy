<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Support\Excel;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Impor data dari file Excel lama sekolah:
 *  1. "Pembayaran Uang Sekolah" (sheet Payment Summary + sheet per kelas) → siswa, tagihan, saldo pembayaran awal
 *  2. "Monitoring Pemasukan" (sheet Pemasukan) → transaksi pembayaran
 */
class LegacyImporter
{
    public array $log = [];

    public array $stats = ['students' => 0, 'invoices' => 0, 'opening_payments' => 0, 'payments' => 0, 'warnings' => 0];

    /** nama siswa (dinormalisasi) => student_id */
    protected array $nameToStudent = [];

    public static function norm(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }

    protected array $fees = [];

    protected array $methods = [];

    public function __construct(private BillingService $billing, private PaymentService $payments) {}

    public function run(string $summaryPath, ?string $monitoringPath = null, ?string $yearName = null): array
    {
        if (Student::whereNotNull('import_ref')->where('import_ref', 'like', 'PS-%')->exists()) {
            throw new \RuntimeException('Data dari file lama sudah pernah diimpor. Impor ulang dibatalkan agar data tidak dobel.');
        }

        $year = $yearName ? AcademicYear::where('name', $yearName)->first() : AcademicYear::active();
        $year ??= AcademicYear::active();

        DB::transaction(function () use ($summaryPath, $monitoringPath, $year) {
            $logged = $monitoringPath ? $this->readMonitoring($monitoringPath) : [];
            $this->importSummary($summaryPath, $year, $logged);
            if ($monitoringPath) {
                $this->importPayments($logged);
            }
        });

        return ['stats' => $this->stats, 'log' => $this->log];
    }

    // ------------------------------------------------------------------

    protected function warn(string $msg): void
    {
        $this->log[] = $msg;
        $this->stats['warnings']++;
    }

    protected function fee(string $name): int
    {
        $name = trim($name) ?: 'Lainnya';
        if (! isset($this->fees[strtolower($name)])) {
            $fee = FeeType::whereRaw('LOWER(name) = ?', [strtolower($name)])->first()
                ?? FeeType::create(['name' => $name, 'sort_order' => 900]);
            $this->fees[strtolower($name)] = $fee->id;
        }

        return $this->fees[strtolower($name)];
    }

    protected function method(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        if (! isset($this->methods[strtolower($name)])) {
            $m = PaymentMethod::whereRaw('LOWER(name) = ?', [strtolower($name)])->first()
                ?? PaymentMethod::create(['name' => $name, 'sort_order' => 900]);
            $this->methods[strtolower($name)] = $m->id;
        }

        return $this->methods[strtolower($name)];
    }

    /** Persen diskon dari sel: 0.25 / "25%" / "20%, 10%" (dijumlah) / "75 %". */
    public static function parsePercent($v): array
    {
        if ($v === null || $v === '') {
            return [0.0, null];
        }
        if (is_numeric($v)) {
            $p = (float) $v;

            return [$p <= 1 ? $p * 100 : $p, null];
        }
        preg_match_all('/(\d+(?:[.,]\d+)?)\s*%?/', (string) $v, $m);
        $parts = array_map(fn ($x) => (float) str_replace(',', '.', $x), $m[1]);
        $sum = array_sum($parts);

        return [min(100, $sum), count($parts) > 1 ? implode('% + ', $parts).'%' : null];
    }

    /**
     * Uraikan sel biaya menjadi [gross, discount%, net, qty].
     * Mengenali rumus "=9000000-(9000000*25%)", "=2587500*4", atau angka biasa (dianggap nilai bersih).
     */
    public static function parseAmountCell($formula, $calculated, float $discPct): array
    {
        $net = is_numeric($calculated) ? (int) round($calculated) : 0;
        $f = is_string($formula) ? str_replace(' ', '', $formula) : '';

        if (preg_match('/^=(\d+(?:\.\d+)?)-\(?\1\*(\d+(?:\.\d+)?)(%?)\)?$/', $f, $m)) {
            $gross = (int) round((float) $m[1]);
            $pct = $m[3] === '%' ? (float) $m[2] : (float) $m[2] * 100;

            return [$gross, $pct, $gross - (int) round($gross * $pct / 100), 1];
        }
        if (preg_match('/^=(\d+(?:\.\d+)?)\*(\d+)$/', $f, $m)) {
            $unit = (int) round((float) $m[1]);

            return [$unit * (int) $m[2], 0.0, $unit * (int) $m[2], (int) $m[2]];
        }
        if ($discPct > 0 && $discPct < 100 && $net > 0) {
            $gross = (int) round($net / (1 - $discPct / 100));

            return [$gross, $discPct, $net, 1];
        }

        return [$net, 0.0, $net, 1];
    }

    protected function cell(Worksheet $ws, string $col, int $row): array
    {
        $c = $ws->getCell($col.$row);
        $raw = $c->getValue();
        try {
            $calc = $c->getCalculatedValue();
        } catch (\Throwable) {
            $calc = null;
        }

        return [$raw, $calc];
    }

    protected function importSummary(string $path, ?AcademicYear $year, array $logged): void
    {
        $book = IOFactory::load($path);
        $ws = $book->getSheetByName('Payment Summary') ?? $book->getSheet(0);
        $grades = GradeLevel::pluck('id', 'code')->mapWithKeys(fn ($id, $c) => [strtolower($c) => $id]);

        // Tanggal bayar dari sheet per kelas (kolom S), dipetakan ke baris Payment Summary
        $paidDates = [];
        foreach ($book->getAllSheets() as $sheet) {
            if (in_array($sheet->getTitle(), ['Payment Summary', 'Total Students'])) {
                continue;
            }
            for ($r = 2; $r <= min($sheet->getHighestDataRow(), 400); $r++) {
                $a = $sheet->getCell('A'.$r)->getValue();
                if (is_string($a) && preg_match("/'Payment Summary'!A(\d+)/", $a, $m)) {
                    $d = Excel::toDate($sheet->getCell('S'.$r)->getValue());
                    if ($d && $d > now()->toDateString()) {
                        // Tanggal di masa depan hampir pasti salah ketik tahun (mis. 12-12-2026 untuk 12-12-2025)
                        $fixed = \Illuminate\Support\Carbon::parse($d)->subYear()->toDateString();
                        $this->warn("Tanggal bayar {$d} pada sheet {$sheet->getTitle()} baris {$r} ada di masa depan; dianggap {$fixed}. Mohon dicek.");
                        $d = $fixed;
                    }
                    if ($d) {
                        $paidDates[(int) $m[1]] = $d;
                    }
                }
            }
        }

        $feeCols = [
            // kolom => [nama jenis biaya, kolom diskon]
            'E' => ['Registration Fee', null],
            'F' => ['Matriculation Fee', 'G'],
            'H' => ['Building Fund', 'I'],
            'J' => ['Annual Fee', 'K'],
            'L' => ['Tuition Fee', 'N'],
            'M' => ['Tuition Fee', 'N'],
            'O' => ['Uniform', null],
        ];

        $highest = $ws->getHighestDataRow();
        for ($r = 2; $r <= $highest; $r++) {
            [, $name] = $this->cell($ws, 'C', $r);
            $name = is_string($name) ? trim(preg_replace('/\s+/', ' ', $name)) : '';
            if ($name === '' || str_starts_with($name, '#') || preg_match('/^(grand\s*)?total\b|^jumlah\b/i', $name)) {
                continue;
            }
            [, $class] = $this->cell($ws, 'B', $r);
            [, $nick] = $this->cell($ws, 'D', $r);
            [, $desc] = $this->cell($ws, 'S', $r);
            [, $notes] = $this->cell($ws, 'T', $r);
            [, $paid] = $this->cell($ws, 'Q', $r);
            [, $total] = $this->cell($ws, 'P', $r);

            $gradeId = $grades[strtolower(trim((string) $class))] ?? null;
            if (! $gradeId && $class) {
                $this->warn("Baris {$r} ({$name}): kelas '{$class}' tidak dikenal.");
            }

            $student = Student::create([
                'name' => $name,
                'nickname' => is_string($nick) ? trim($nick) : null,
                'grade_level_id' => $gradeId,
                'status' => 'aktif',
                'import_ref' => 'PS-'.$r,
                'notes' => trim(implode(' · ', array_filter([is_string($desc) ? $desc : null, is_scalar($notes) ? (string) $notes : null]))) ?: null,
            ]);
            $this->nameToStudent[self::norm($name)] ??= $student->id;
            $this->stats['students']++;

            // ----- Tagihan -----
            $items = [];
            foreach ($feeCols as $col => [$feeName, $discCol]) {
                [$f, $calc] = $this->cell($ws, $col, $r);
                $discPct = 0.0;
                $discNote = null;
                if ($discCol) {
                    [, $dv] = $this->cell($ws, $discCol, $r);
                    [$discPct, $discNote] = self::parsePercent($dv);
                }
                [$gross, $pct, $net, $qty] = self::parseAmountCell($f, $calc, $discPct);
                if ($gross <= 0 && $net <= 0) {
                    continue;
                }
                $label = $col === 'L' ? 'Per Term' : ($col === 'M' ? 'Per Tahun' : null);
                $items[] = [
                    'fee_type_id' => $this->fee($feeName),
                    'description' => $label,
                    'quantity' => $qty,
                    'unit_price' => (int) round($gross / max(1, $qty)),
                    'discount_percent' => round($pct, 2),
                    'discount_amount' => $gross - $net,
                    'discount_note' => $discNote,
                ];
            }

            $invoice = null;
            if ($items) {
                $scheme = is_string($desc) && in_array(trim($desc), Invoice::SCHEMES) ? trim($desc) : null;
                $invoice = $this->billing->create([
                    'student_id' => $student->id,
                    'academic_year_id' => $year?->id,
                    'title' => 'Biaya Sekolah '.($year?->name ?? ''),
                    'issue_date' => $year?->start_date?->toDateString() ?? now()->toDateString(),
                    'payment_scheme' => $scheme,
                    'notes' => 'Diimpor dari Payment Summary'.(is_scalar($notes) && $notes !== '' ? ' · '.$notes : ''),
                ], $items);
                $this->stats['invoices']++;

                if (is_numeric($total) && (int) round($total) !== (int) $invoice->total_amount) {
                    $this->warn("{$name}: total di Excel ".rupiah($total).' berbeda dengan total item '.rupiah($invoice->total_amount).'.');
                }
            }

            // ----- Saldo pembayaran awal -----
            $paid = is_numeric($paid) ? (int) round($paid) : 0;
            if ($paid > 0 && $invoice) {
                $invoiceFeeIds = $invoice->items->pluck('fee_type_id')->unique()->all();
                $alreadyLogged = collect($logged[self::norm($name)] ?? [])
                    ->filter(fn ($row) => in_array($this->fee($row['fee']), $invoiceFeeIds))->sum('amount');
                $opening = $paid - $alreadyLogged;
                if ($opening < 0) {
                    $this->warn("{$name}: kolom Paid (".rupiah($paid).') lebih kecil dari pembayaran tercatat di Monitoring ('.rupiah($alreadyLogged).'). Saldo awal tidak dibuat.');
                } elseif ($opening > 0) {
                    $invoice->load('items');
                    $alloc = PaymentService::autoAllocate($opening, $invoice->items);
                    $lines = collect($alloc)->map(fn ($amt, $itemId) => ['invoice_item_id' => $itemId, 'amount' => $amt])->values()->all();
                    $left = $opening - array_sum($alloc);
                    if ($left > 0) {
                        $lines[] = ['fee_type_id' => $this->fee('Lainnya'), 'student_id' => $student->id, 'description' => 'Kelebihan bayar (impor)', 'amount' => $left];
                        $this->warn("{$name}: pembayaran melebihi tagihan sebesar ".rupiah($left).'.');
                    }
                    $this->payments->create([
                        'payment_date' => $paidDates[$r] ?? ($year?->start_date?->copy()->subDay()->toDateString() ?? now()->toDateString()),
                        'student_id' => $student->id,
                        'receipt_no' => 'SA-'.str_pad((string) $student->id, 4, '0', STR_PAD_LEFT),
                        'notes' => 'Saldo pembayaran sebelum sistem (impor dari kolom Paid)',
                    ], $lines);
                    $this->stats['opening_payments']++;
                }
            }
        }
    }

    /**
     * Baca sheet Pemasukan → [nama siswa => [rows]]; baris non-siswa pada key ''.
     * Siswa dicocokkan lewat nama (kolom Student Name / sheet Data Siswa), bukan nomor baris,
     * karena urutan Payment Summary bisa berubah setelah Data Siswa disalin.
     */
    protected function readMonitoring(string $path): array
    {
        $dataSiswa = [];
        foreach (Excel::read($path, 'Data Siswa') as $r) {
            if (is_numeric($r[0] ?? null) && ! empty($r[2])) {
                $dataSiswa[(int) $r[0]] = (string) $r[2];
            }
        }
        $rows = Excel::read($path, 'Pemasukan');
        $out = [];
        foreach ($rows as $i => $r) {
            if ($i < 5) {
                continue; // judul & header
            }
            $amount = $r[9] ?? null;
            if ($amount === null || $amount === '' || ! is_numeric($amount)) {
                continue;
            }
            $no = is_numeric($r[3] ?? null) ? (int) $r[3] : 0;
            $key = $no ? self::norm(($r[5] ?? null) ?: ($dataSiswa[$no] ?? '')) : '';
            $out[$key][] = [
                'student_no' => $no,
                'line' => $i + 1,
                'date' => Excel::toDate($r[1] ?? null),
                'receipt' => is_scalar($r[2] ?? null) ? trim((string) $r[2]) : '',
                'name' => trim((string) ($r[5] ?? '')),
                'fee' => trim((string) ($r[6] ?? '')) ?: 'Lainnya',
                'scheme' => trim((string) ($r[7] ?? '')),
                'method' => trim((string) ($r[8] ?? '')),
                'amount' => (int) round($amount),
                'notes' => trim((string) ($r[10] ?? '')),
            ];
        }

        return $out;
    }

    protected function importPayments(array $logged): void
    {
        $seq = 0;
        foreach ($logged as $key => $rows) {
            $studentId = $key !== '' ? ($this->nameToStudent[$key] ?? null) : null;
            if ($key !== '' && ! $studentId) {
                $this->warn("Pemasukan: siswa '{$rows[0]['name']}' (Student No. {$rows[0]['student_no']}) tidak ditemukan di Payment Summary; dicatat tanpa siswa.");
            }
            foreach ($rows as $row) {
                if (! $row['date']) {
                    $this->warn("Pemasukan baris {$row['line']}: tanggal tidak valid, dilewati.");

                    continue;
                }
                $feeId = $this->fee($row['fee']);
                $lines = [];
                $amount = $row['amount'];
                if ($studentId && $amount > 0) {
                    $items = \App\Models\InvoiceItem::query()
                        ->whereHas('invoice', fn ($q) => $q->where('student_id', $studentId)->whereNull('voided_at'))
                        ->where('fee_type_id', $feeId)->whereColumn('paid_amount', '<', 'amount')->orderBy('id')->get();
                    foreach (PaymentService::autoAllocate($amount, $items) as $itemId => $amt) {
                        $lines[] = ['invoice_item_id' => $itemId, 'amount' => $amt];
                        $amount -= $amt;
                    }
                }
                if ($studentId && $amount > 0 && \App\Models\InvoiceItem::where('fee_type_id', $feeId)
                    ->whereHas('invoice', fn ($q) => $q->where('student_id', $studentId))->exists()) {
                    $this->warn("Pemasukan baris {$row['line']} ({$row['name']}): {$row['fee']} ".rupiah($amount).' melebihi sisa tagihan, dicatat sebagai kelebihan bayar.');
                }
                if ($amount != 0) {
                    $lines[] = ['fee_type_id' => $feeId, 'student_id' => $studentId, 'description' => $row['notes'] ?: null, 'amount' => $amount];
                }

                $receipt = $row['receipt'];
                if ($receipt === '' || str_contains($receipt, ' ') || \App\Models\Payment::where('receipt_no', $receipt)->exists()) {
                    $receipt = 'IMP-'.str_pad((string) ++$seq, 5, '0', STR_PAD_LEFT);
                }
                $this->payments->create([
                    'payment_date' => $row['date'],
                    'student_id' => $studentId,
                    'payer_name' => $studentId ? null : ($row['name'] ?: 'Umum'),
                    'payment_method_id' => $this->method($row['method']),
                    'receipt_no' => $receipt,
                    'notes' => trim(implode(' · ', array_filter([$row['scheme'], $row['notes'], $row['receipt'] !== $receipt && $row['receipt'] ? 'Kwitansi asli: '.$row['receipt'] : null]))) ?: null,
                    'allow_overpay' => true,
                ], $lines);
                $this->stats['payments']++;
            }
        }
    }
}
