@extends('layouts.app')
@section('title', 'Rekap Pengeluaran')
@section('content')
@include('reports._header', ['title' => 'Rekap Pengeluaran per Bulan'])
<form class="row g-2 mb-3 align-items-end no-print">@include('partials.period-filter')
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div></form>
<div class="card mb-3"><div class="card-header">Per Kategori</div>
    @include('reports._pivot', ['pivot' => $byCat, 'firstCol' => 'Kategori'])</div>
<div class="card"><div class="card-header">Per Metode / Sumber Dana</div>
    @include('reports._pivot', ['pivot' => $byMethod, 'firstCol' => 'Metode'])</div>
@endsection
