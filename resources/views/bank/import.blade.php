@extends('layouts.app')
@section('title', 'Impor Mutasi Bank')
@section('content')
<h1 class="page-title mb-3">Impor Mutasi Bank</h1>
<div class="card" style="max-width:760px"><div class="card-body">
    <ol class="small">
        <li>Unduh mutasi dari internet banking (KlikBCA / Livin' Mandiri / dll) dalam format <strong>CSV atau Excel</strong>.</li>
        <li>Pilih rekening dan unggah file. Di langkah berikutnya Anda menentukan kolom tanggal, keterangan, dan nominal.</li>
        <li>Mutasi yang sudah pernah diimpor otomatis dilewati (tidak dobel).</li>
        <li>Setelah impor, sistem mencoba mencocokkan otomatis dengan pembayaran & pengeluaran yang sudah dicatat.</li>
    </ol>
    <form method="post" action="{{ route('bank.import.preview') }}" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-4"><label class="form-label required">Rekening</label>
            <select name="bank_account_id" class="form-select" required>
                @foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach
            </select></div>
        <div class="col-md-8"><label class="form-label required">File mutasi</label>
            <input type="file" name="file" class="form-control" accept=".csv,.txt,.xlsx,.xls" required></div>
        <div class="col-12"><button class="btn btn-brand"><i class="bi bi-arrow-right"></i> Lanjut</button></div>
    </form>
</div></div>
@endsection
