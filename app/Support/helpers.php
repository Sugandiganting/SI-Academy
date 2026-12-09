<?php

use App\Models\Setting;
use App\Support\PerPage;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** Format angka menjadi "Rp 1.234.567". */
    function rupiah($value, bool $withPrefix = true): string
    {
        $value = (int) round((float) $value);
        $s = number_format(abs($value), 0, ',', '.');

        return ($value < 0 ? '-' : '').($withPrefix ? 'Rp '.$s : $s);
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia, mis. "09 Des 2026". */
    function tgl($date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('parse_money')) {
    /** Ubah input "1.250.000" / "Rp 1,250,000" menjadi integer. */
    function parse_money($value): int
    {
        if (is_int($value) || is_float($value)) {
            return (int) round($value);
        }
        $value = trim((string) $value);
        $neg = str_starts_with($value, '-') || str_starts_with($value, '(');
        $digits = preg_replace('/[^\d]/', '', preg_replace('/[,.]\d{1,2}$/', '', $value));

        return ($neg ? -1 : 1) * (int) $digits;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('terbilang')) {
    /** Angka ke kata (Bahasa Indonesia) untuk kwitansi. */
    function terbilang($n): string
    {
        $n = (int) abs($n);
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 12) {
            return $words[$n];
        }
        if ($n < 20) {
            return terbilang($n - 10).' belas';
        }
        if ($n < 100) {
            return trim(terbilang(intdiv($n, 10)).' puluh '.terbilang($n % 10));
        }
        if ($n < 200) {
            return trim('seratus '.terbilang($n - 100));
        }
        if ($n < 1000) {
            return trim(terbilang(intdiv($n, 100)).' ratus '.terbilang($n % 100));
        }
        if ($n < 2000) {
            return trim('seribu '.terbilang($n - 1000));
        }
        if ($n < 1000000) {
            return trim(terbilang(intdiv($n, 1000)).' ribu '.terbilang($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(terbilang(intdiv($n, 1000000)).' juta '.terbilang($n % 1000000));
        }
        if ($n < 1000000000000) {
            return trim(terbilang(intdiv($n, 1000000000)).' miliar '.terbilang($n % 1000000000));
        }

        return trim(terbilang(intdiv($n, 1000000000000)).' triliun '.terbilang($n % 1000000000000));
    }
}

if (! function_exists('school_logo')) {
    /**
     * URL logo sekolah: logo yang diunggah di Pengaturan, atau logo bawaan.
     * $mark = true → versi lambang saja (untuk ikon kecil / kop surat).
     */
    function school_logo(bool $mark = false): string
    {
        $custom = setting('school_logo');
        if ($custom && is_file(public_path($custom))) {
            return asset($custom);
        }

        return asset($mark ? 'images/logo-mark.png' : 'images/logo.png');
    }
}

if (! function_exists('per_page')) {
    /** Jumlah data per halaman sesuai pilihan pengguna ("semua" = seluruh data). */
    function per_page(int|string $default = 25): int
    {
        return PerPage::resolve($default);
    }
}
