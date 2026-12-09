<?php

use App\Services\LegacyImporter;
use Illuminate\Support\Facades\Artisan;

Artisan::command('sekolah:import-legacy {summary : File "Pembayaran Uang Sekolah" .xlsx} {monitoring? : File "Monitoring Pemasukan" .xlsx} {--year= : Nama tahun ajaran, mis. 2026-2027}', function (LegacyImporter $importer) {
    $this->info('Mengimpor data dari file Excel lama...');
    $result = $importer->run($this->argument('summary'), $this->argument('monitoring'), $this->option('year'));
    foreach ($result['stats'] as $k => $v) {
        $this->line(str_pad($k, 20).': '.$v);
    }
    foreach ($result['log'] as $l) {
        $this->warn('- '.$l);
    }
    $this->info('Selesai.');
})->purpose('Impor siswa, tagihan, dan pemasukan dari file Excel lama sekolah');

Artisan::command('sekolah:setup', function () {
    $this->call('migrate', ['--force' => true]);
    if (\App\Models\User::count() === 0) {
        $this->info('Database baru: mengisi data awal (kelas, jenis biaya, akun admin)...');
        $this->call('db:seed', ['--force' => true]);
    }
})->purpose('Siapkan/perbarui struktur database; isi data awal hanya bila database masih kosong');

Artisan::command('sekolah:lengkapi-siswa {file : File master siswa .xlsx, mis. "STUDENTS 2026.xlsx"} {--dry-run : Hanya uji, tidak menyimpan}', function (\App\Services\StudentMasterImporter $importer) {
    $this->info('Melengkapi data siswa & orang tua...');
    $result = $importer->run($this->argument('file'), (bool) $this->option('dry-run'));
    $labels = ['rows' => 'Baris siswa di file', 'updated' => 'Siswa diperbarui', 'created' => 'Siswa baru', 'renamed' => 'Nama dilengkapi',
        'moved' => 'Ditandai pindah', 'families_created' => 'Data orang tua baru', 'families_updated' => 'Data orang tua dilengkapi'];
    foreach ($result['stats'] as $k => $v) {
        $this->line(str_pad($labels[$k] ?? $k, 28).': '.$v);
    }
    if ($result['log']) {
        $this->warn('Perlu dicek:');
        foreach ($result['log'] as $l) {
            $this->line('  - '.$l);
        }
    }
    $this->info($this->option('dry-run') ? 'Uji selesai (tidak ada yang disimpan).' : 'Selesai.');
})->purpose('Lengkapi data siswa & orang tua dari file master siswa (baris merah = pindah)');
