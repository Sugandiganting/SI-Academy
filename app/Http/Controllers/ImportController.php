<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Services\LegacyImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportController extends Controller
{
    public function index()
    {
        return view('import.index', [
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'driver' => DB::getDriverName(),
        ]);
    }

    public function store(Request $request, LegacyImporter $importer)
    {
        $request->validate([
            'summary' => ['required', 'file', 'mimes:xlsx', 'max:20480'],
            'monitoring' => ['nullable', 'file', 'mimes:xlsx', 'max:20480'],
            'year' => ['nullable', 'exists:academic_years,name'],
        ], [], ['summary' => 'file Pembayaran Uang Sekolah', 'monitoring' => 'file Monitoring Pemasukan']);

        @set_time_limit(600);
        try {
            $result = $importer->run(
                $request->file('summary')->getRealPath(),
                $request->file('monitoring')?->getRealPath(),
                $request->input('year'),
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Impor gagal: '.$e->getMessage());
        }

        return redirect()->route('import.index')->with('import_result', $result)->with('success', 'Impor data selesai.');
    }

    /** Unduh salinan database (SQLite) untuk cadangan. */
    public function backup()
    {
        if (DB::getDriverName() !== 'sqlite') {
            return back()->with('warning', 'Database memakai MySQL. Gunakan phpMyAdmin (Export) atau perintah <code>mysqldump</code> untuk backup.');
        }
        $path = DB::connection()->getDatabaseName();

        return response()->download($path, 'backup-keuangan-'.now()->format('Ymd-His').'.sqlite');
    }
}
