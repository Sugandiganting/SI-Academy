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
