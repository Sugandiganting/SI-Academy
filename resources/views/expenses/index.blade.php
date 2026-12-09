@extends('layouts.app')
@section('title', 'Pengeluaran')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Pengeluaran</h1>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('reports.expenses', ['from' => $from, 'to' => $to]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pie-chart"></i> Laporan</a>
        @can('expenses')<a href="{{ route('expenses.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Catat Pengeluaran</a>@endcan
    </div>
</div>
<form class="row g-2 mb-3 align-items-end">
    @include('partials.period-filter')
    <div class="col-md-3"><label class="form-label">Cari</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Keterangan, penerima, nomor..."></div>
    <div class="col-auto"><label class="form-label">Kategori</label><select name="category" class="form-select form-select-sm">
        <option value="">Semua</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select></div>
    <div class="col-auto"><label class="form-label">Tampilkan</label><select name="show" class="form-select form-select-sm">
        <option value="">Sah</option><option value="batal" @selected(request('show') === 'batal')>Dibatalkan</option></select></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="card">
    <div class="card-header">Total: <span class="text-danger">{{ rupiah($total) }}</span></div>
    <div class="table-responsive"><table class="table table-hover table-sm mb-0">
        <thead><tr><th>Tanggal</th><th>Nomor</th><th>Kategori</th><th>Keterangan</th><th>Dibayar kepada</th><th>Metode</th><th class="money">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse($expenses as $e)
            <tr @class(['text-muted text-decoration-line-through' => $e->voided_at])>
                <td>{{ tgl($e->expense_date) }}</td>
                <td>{{ $e->number }}</td>
                <td>{{ $e->category?->name }}</td>
                <td>{{ $e->description }} @if($e->attachment_path)<a href="{{ route('expenses.attachment', $e) }}" target="_blank" title="Lampiran"><i class="bi bi-paperclip"></i></a>@endif
                    @if($e->voided_at)<div class="small">Batal: {{ $e->void_reason }}</div>@endif</td>
                <td>{{ $e->payee ?? '-' }}</td>
                <td>{{ $e->method?->name ?? '-' }}</td>
                <td class="money">{{ rupiah($e->amount) }}</td>
                <td class="text-end text-nowrap">
                    @can('expenses')
                        @if(!$e->voided_at)
                            <a href="{{ route('expenses.edit', $e) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="{{ route('expenses.void', $e) }}" class="d-inline" onsubmit="const r = prompt('Alasan pembatalan:'); if (!r) return false; this.reason.value = r;">
                                @csrf <input type="hidden" name="reason"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i></button></form>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pengeluaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-3">{{ $expenses->links() }}</div>
@endsection
