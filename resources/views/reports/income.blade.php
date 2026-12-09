@extends('layouts.app')
@section('title', 'Rekap Pemasukan')
@section('content')
@include('reports._header', ['title' => 'Rekap Pemasukan per Bulan'])
<form class="row g-2 mb-3 align-items-end no-print">@include('partials.period-filter')
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div></form>
<p class="small text-muted">Pemasukan dihitung berdasarkan <strong>tanggal pembayaran diterima</strong> (bukan bulan tagihan). Pembayaran yang dibatalkan tidak dihitung.</p>
<div class="card mb-3"><div class="card-header">Per Jenis Biaya (Fee Type)</div>
    @include('reports._pivot', ['pivot' => $byFee, 'firstCol' => 'Jenis Biaya'])</div>
<div class="card"><div class="card-header">Per Metode Pembayaran</div>
    @include('reports._pivot', ['pivot' => $byMethod, 'firstCol' => 'Metode'])</div>
@endsection
