<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Sequence;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Membuat nomor dokumen otomatis (kwitansi, tagihan, pengeluaran) sesuai format
 * yang diatur di menu Pengaturan.
 *
 * Token yang didukung:
 *   {YYYY} tahun 4 digit, {YY} tahun 2 digit, {MM} bulan, {DD} tanggal,
 *   {ROM} bulan dalam angka romawi, {TA} tahun ajaran (mis. 2026-2027),
 *   {SEQ} nomor urut, {SEQ:4} nomor urut 4 digit (0001).
 * Reset nomor urut: yearly (tiap tahun), monthly (tiap bulan), never (tidak pernah).
 */
class NumberGenerator
{
    public const TYPES = ['receipt', 'invoice', 'expense'];

    public function next(string $type, $date = null, ?string $existsInTable = null, string $column = 'number'): string
    {
        $date = Carbon::parse($date ?? now());
        $format = (string) Setting::get($type.'_format');
        $reset = (string) Setting::get($type.'_reset', 'yearly');
        $period = match ($reset) {
            'monthly' => $date->format('Y-m'),
            'never' => '',
            default => $date->format('Y'),
        };

        return DB::transaction(function () use ($type, $period, $format, $date, $existsInTable, $column) {
            $seq = Sequence::query()->where('key', $type)->where('period', $period)->lockForUpdate()->first();
            if (! $seq) {
                $seq = Sequence::create(['key' => $type, 'period' => $period, 'last_number' => 0]);
            }

            // Lewati nomor yang ternyata sudah dipakai (mis. data impor).
            for ($i = 0; $i < 1000; $i++) {
                $seq->last_number++;
                $number = $this->format($format, $date, $seq->last_number);
                if (! $existsInTable || ! DB::table($existsInTable)->where($column, $number)->exists()) {
                    break;
                }
            }
            $seq->save();

            return $number;
        });
    }

    public function preview(string $format, $date = null, int $seq = 1): string
    {
        return $this->format($format, Carbon::parse($date ?? now()), $seq);
    }

    public function format(string $format, Carbon $date, int $seq): string
    {
        $ta = AcademicYear::active()?->name ?? $date->format('Y').'-'.($date->year + 1);
        $romans = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        $out = strtr($format, [
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
            '{ROM}' => $romans[$date->month],
            '{TA}' => $ta,
        ]);

        $out = preg_replace_callback('/\{SEQ(?::(\d+))?\}/', function ($m) use ($seq) {
            $pad = isset($m[1]) ? (int) $m[1] : 0;

            return str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);
        }, $out);

        if (! str_contains($format, '{SEQ')) {
            $out .= '-'.$seq;
        }

        return $out;
    }
}
