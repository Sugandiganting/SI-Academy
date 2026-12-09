@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Pembayaran / Pemasukan</h1>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('payments.export', request()->query() + ['from' => $from, 'to' => $to]) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        @can('payments')<a href="{{ route('payments.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Terima Pembayaran</a>@endcan
    </div>
</div>
<form class="row g-2 mb-3 align-items-end">
    @include('partials.period-filter')
    <div class="col-md-3"><label class="form-label">Cari</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Kwitansi, siswa, pembayar, catatan..."></div>
    <div class="col-auto"><label class="form-label">Metode</label><select name="method" class="form-select form-select-sm">
        <option value="">Semua</option>
        @foreach($methods as $m)<option value="{{ $m->id }}" @selected(request('method') == $m->id)>{{ $m->name }}</option>@endforeach
    </select></div>
    <div class="col-auto"><label class="form-label">Jenis Biaya</label><select name="fee" class="form-select form-select-sm">
        <option value="">Semua</option>
        @foreach($fees as $f)<option value="{{ $f->id }}" @selected(request('fee') == $f->id)>{{ $f->name }}</option>@endforeach
    </select></div>
    <div class="col-auto"><label class="form-label">Tampilkan</label><select name="show" class="form-select form-select-sm">
        <option value="">Sah</option><option value="batal" @selected(request('show') === 'batal')>Dibatalkan</option>
    </select></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="card">
    <div class="card-header">Total periode ini: <span class="text-success">{{ rupiah($total) }}</span></div>
    <div class="table-responsive"><table class="table table-hover table-sm mb-0">
        <thead><tr><th>Tanggal</th><th>No. Kwitansi</th><th>Siswa / Pembayar</th><th>Rincian</th><th>Metode</th><th class="money">Jumlah</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr @class(['text-muted text-decoration-line-through' => $p->voided_at])>
                <td>{{ tgl($p->payment_date) }}</td>
                <td><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                <td>{{ $p->studentNames() ?: $p->payer }}@if($p->guardian)<div class="small text-muted">{{ $p->guardian->name }}</div>@endif</td>
                <td class="small">{{ $p->lines->map(fn($l) => $l->feeType?->name)->unique()->implode(', ') }}@if($p->notes)<div class="text-muted">{{ \Illuminate\Support\Str::limit($p->notes, 50) }}</div>@endif</td>
                <td>{{ $p->method?->name }}</td>
                <td class="money">{{ rupiah($p->amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pembayaran pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
