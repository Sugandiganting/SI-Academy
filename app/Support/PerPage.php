<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Pilihan "jumlah data per halaman" (10, 25, ... , Semua).
 * Pilihan terakhir diingat per halaman selama sesi login.
 */
class PerPage
{
    public const OPTIONS = ['10', '25', '50', '100', '250', '500', 'semua'];

    /** Angka yang dipakai untuk "Semua" (cukup besar untuk seluruh data). */
    public const ALL = 1000000;

    public static function resolve(int|string $default = 25): int
    {
        $request = request();
        $key = 'per_page.'.($request->route()?->getName() ?? $request->path());
        $value = (string) $request->query('per_page', '');

        if (in_array($value, self::OPTIONS, true)) {
            session([$key => $value]);
        } else {
            $value = (string) session($key, $default);
        }

        if ($value === 'semua') {
            return self::ALL;
        }

        return in_array($value, self::OPTIONS, true) ? (int) $value : (int) $default;
    }

    /** Pecah koleksi yang sudah dihitung (laporan, mutasi) menjadi halaman. */
    public static function paginate(Collection $items, int|string $default = 'semua'): LengthAwarePaginator
    {
        $perPage = self::resolve($default);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->except('page')]
        );
    }

    /** Nilai pilihan yang sedang aktif, untuk menandai <option> terpilih. */
    public static function current(LengthAwarePaginator $p): string
    {
        return $p->perPage() >= self::ALL ? 'semua' : (string) $p->perPage();
    }
}
