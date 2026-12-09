@extends('layouts.app')
@section('title', 'Pemetaan Kolom Mutasi')
@section('content')
<h1 class="page-title mb-1">Pemetaan Kolom — {{ $account->name }}</h1>
<p class="text-muted small">File berisi {{ $totalRows }} baris. Tentukan kolom mana yang berisi tanggal, keterangan, dan nominal.</p>
@php
$colOpts = function ($name, $selected, $allowEmpty = true) use ($cols) {
    $h = '<select name="'.$name.'" class="form-select form-select-sm">'.($allowEmpty ? '<option value="">-</option>' : '');
    for ($c = 0; $c < $cols; $c++) { $h .= '<option value="'.$c.'"'.($selected === $c ? ' selected' : '').'>Kolom '.chr(65 + $c % 26).'</option>'; }
    return $h.'</select>';
};
@endphp
<form method="post" action="{{ route('bank.import.store') }}" x-data="{ mode: @js($guess['in'] !== null || $guess['out'] !== null ? 'split' : 'single') }">
    @csrf
    <input type="hidden" name="bank_account_id" value="{{ $account->id }}">
    <input type="hidden" name="path" value="{{ $path }}">
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-2"><label class="form-label">Data mulai baris ke-</label>
            <input type="number" name="start_row" min="1" class="form-control form-control-sm" value="{{ $headerIdx + 2 }}"></div>
        <div class="col-md-2"><label class="form-label required">Kolom Tanggal</label>{!! $colOpts('col_date', $guess['date'] ?? 0, false) !!}</div>
        <div class="col-md-2"><label class="form-label">Format tanggal</label>
            <select name="date_order" class="form-select form-select-sm"><option value="dmy">dd/mm/yyyy</option><option value="mdy">mm/dd/yyyy</option><option value="ymd">yyyy-mm-dd</option></select></div>
        <div class="col-md-3"><label class="form-label required">Kolom Keterangan</label>{!! $colOpts('col_desc', $guess['desc'] ?? 1, false) !!}</div>
        <div class="col-md-3"><label class="form-label">Keterangan tambahan</label>{!! $colOpts('col_desc2', null) !!}</div>
        <div class="col-12">
            <label class="form-label">Format nominal</label>
            <div class="form-check"><input class="form-check-input" type="radio" name="amount_mode" value="split" id="m1" x-model="mode">
                <label class="form-check-label" for="m1">Dua kolom terpisah: Dana Masuk (Kredit) & Dana Keluar (Debit) — mis. Mandiri</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="amount_mode" value="single" id="m2" x-model="mode">
                <label class="form-check-label" for="m2">Satu kolom nominal dengan tanda CR/DB atau minus — mis. BCA</label></div>
        </div>
        <div class="col-md-3" x-show="mode==='split'"><label class="form-label">Kolom Dana Masuk (Kredit)</label>{!! $colOpts('col_in', $guess['in']) !!}</div>
        <div class="col-md-3" x-show="mode==='split'"><label class="form-label">Kolom Dana Keluar (Debit)</label>{!! $colOpts('col_out', $guess['out']) !!}</div>
        <div class="col-md-3" x-show="mode==='single'"><label class="form-label">Kolom Nominal</label>{!! $colOpts('col_amount', $guess['amount']) !!}</div>
        <div class="col-md-3" x-show="mode==='single'"><label class="form-label">Kolom CR/DB (bila terpisah)</label>{!! $colOpts('col_type', $guess['type']) !!}</div>
        <div class="col-md-3"><label class="form-label">Kolom Saldo (opsional)</label>{!! $colOpts('col_balance', $guess['balance']) !!}</div>
    </div></div>

    <div class="card mb-3"><div class="card-header">Pratinjau (25 baris pertama)</div>
        <div class="table-responsive" style="max-height:50vh"><table class="table table-sm table-bordered small mb-0">
            <thead><tr><th>#</th>@for($c = 0; $c < $cols; $c++)<th>Kolom {{ chr(65 + $c % 26) }}</th>@endfor</tr></thead>
            <tbody>
            @foreach($rows as $i => $r)
                <tr @class(['table-warning' => $i === $headerIdx])><td>{{ $i + 1 }}</td>
                    @for($c = 0; $c < $cols; $c++)<td>{{ is_scalar($r[$c] ?? null) ? $r[$c] : '' }}</td>@endfor</tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
    <button class="btn btn-brand"><i class="bi bi-upload"></i> Impor Sekarang</button>
    <a href="{{ route('bank.import') }}" class="btn btn-light">Kembali</a>
</form>
@endsection
