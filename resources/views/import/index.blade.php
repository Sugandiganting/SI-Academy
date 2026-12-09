@extends('layouts.app')
@section('title', 'Impor Data & Backup')
@section('content')
<h1 class="page-title mb-3">Impor Data & Backup</h1>
@if($r = session('import_result'))
    <div class="card mb-3 border-success"><div class="card-header text-success">Hasil Impor</div><div class="card-body small">
        <div class="row">
            <div class="col">Siswa: <strong>{{ $r['stats']['students'] }}</strong></div>
            <div class="col">Tagihan: <strong>{{ $r['stats']['invoices'] }}</strong></div>
            <div class="col">Saldo bayar awal: <strong>{{ $r['stats']['opening_payments'] }}</strong></div>
            <div class="col">Transaksi pemasukan: <strong>{{ $r['stats']['payments'] }}</strong></div>
            <div class="col">Catatan: <strong>{{ $r['stats']['warnings'] }}</strong></div>
        </div>
        @if($r['log'])
            <hr><div class="fw-semibold mb-1">Hal yang perlu dicek:</div>
            <ul class="mb-0" style="max-height:300px;overflow:auto">@foreach($r['log'] as $l)<li>{{ $l }}</li>@endforeach</ul>
        @endif
    </div></div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-header">Impor dari File Excel Lama (sekali saja)</div><div class="card-body">
            <ol class="small">
                <li><strong>Pembayaran Uang Sekolah</strong> (sheet <em>Payment Summary</em>): membuat data siswa, tagihan tahunan per siswa
                    (Registration, Matriculation, Building Fund, Annual Fee, Tuition, Uniform) lengkap dengan harga asli & diskon yang terbaca dari rumus Excel,
                    serta <em>saldo pembayaran awal</em> dari kolom <em>Paid</em>.</li>
                <li><strong>Monitoring Pemasukan</strong> (sheet <em>Pemasukan</em>, opsional): setiap baris pemasukan dijadikan transaksi pembayaran
                    dan otomatis mengurangi tagihan siswa yang sesuai. Pembayaran yang sudah termasuk di kolom Paid tidak dihitung dua kali.</li>
                <li>Data orang tua belum ada di file lama, silakan dilengkapi setelah impor (menu Siswa → Ubah), atau lewat Impor Siswa dengan NIS.</li>
                <li>Impor hanya bisa dilakukan sekali. Disarankan <a href="{{ route('backup') }}">backup</a> terlebih dahulu.</li>
            </ol>
            <form method="post" action="{{ route('import.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
                <div class="col-12"><label class="form-label required">File "Pembayaran Uang Sekolah" (.xlsx)</label><input type="file" name="summary" class="form-control" accept=".xlsx" required></div>
                <div class="col-12"><label class="form-label">File "Monitoring Pemasukan" (.xlsx)</label><input type="file" name="monitoring" class="form-control" accept=".xlsx"></div>
                <div class="col-md-6"><label class="form-label">Tahun ajaran tagihan</label><select name="year" class="form-select">
                    @foreach($years as $y)<option value="{{ $y->name }}" @selected($y->is_active)>{{ $y->name }}</option>@endforeach</select></div>
                <div class="col-12"><button class="btn btn-brand" onclick="return confirm('Mulai impor? Proses bisa memakan waktu 1-2 menit.')"><i class="bi bi-upload"></i> Mulai Impor</button></div>
            </form>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-header">Backup Database</div><div class="card-body small">
            @if($driver === 'sqlite')
                <p>Unduh salinan seluruh data (file .sqlite). Simpan di tempat aman (flashdisk / Google Drive). Lakukan rutin, mis. setiap minggu.</p>
                <a href="{{ route('backup') }}" class="btn btn-outline-brand"><i class="bi bi-download"></i> Unduh Backup</a>
                <p class="mt-2 mb-0 text-muted">Untuk memulihkan: ganti file <code>database/database.sqlite</code> dengan file backup.</p>
            @else
                <p class="mb-0">Database memakai MySQL. Backup lewat phpMyAdmin (menu Export) atau <code>mysqldump</code>.</p>
            @endif
        </div></div>
        <div class="card"><div class="card-header">Impor Lainnya</div><div class="list-group list-group-flush">
            <a href="{{ route('students.import') }}" class="list-group-item list-group-item-action"><i class="bi bi-people"></i> Impor data siswa & orang tua (template Excel)</a>
            <a href="{{ route('bank.import') }}" class="list-group-item list-group-item-action"><i class="bi bi-bank"></i> Impor mutasi bank (CSV/Excel)</a>
        </div></div>
    </div>
</div>
@endsection
