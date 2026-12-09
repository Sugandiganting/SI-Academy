@extends('layouts.app')
@section('title', 'Arus Kas')
@section('content')
@include('reports._header', ['title' => 'Arus Kas (Pemasukan vs Pengeluaran)'])
<form class="row g-2 mb-3 align-items-end no-print">@include('partials.period-filter')
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div></form>
<div class="row g-3">
    <div class="col-lg-8"><div class="card">
        <div class="table-responsive"><table class="table table-sm table-hover mb-0">
            <thead><tr><th>Bulan</th><th class="money">Pemasukan</th><th class="money">Pengeluaran</th><th class="money">Selisih</th><th class="money">Kumulatif</th></tr></thead>
            <tbody>
            @foreach($rows as $m => $r)
                <tr><td>{{ tgl($m.'-01', 'F Y') }}</td>
                    <td class="money text-success">{{ rupiah($r['in'], false) }}</td>
                    <td class="money text-danger">{{ rupiah($r['out'], false) }}</td>
                    <td class="money {{ $r['net'] < 0 ? 'text-danger' : '' }}">{{ rupiah($r['net'], false) }}</td>
                    <td class="money fw-semibold">{{ rupiah($r['cum'], false) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot class="table-light"><tr><th>Total</th><th class="money">{{ rupiah($income['grand'], false) }}</th><th class="money">{{ rupiah($expense['grand'], false) }}</th>
                <th class="money">{{ rupiah($income['grand'] - $expense['grand'], false) }}</th><th></th></tr></tfoot>
        </table></div>
    </div></div>
    <div class="col-lg-4"><div class="card"><div class="card-header">Saldo Rekening (berdasarkan mutasi bank)</div>
        <ul class="list-group list-group-flush">
            @forelse($accounts as $a)<li class="list-group-item d-flex"><span>{{ $a['name'] }}</span><span class="ms-auto money">{{ rupiah($a['balance']) }}</span></li>
            @empty<li class="list-group-item text-muted small">Belum ada rekening.</li>@endforelse
        </ul>
    </div></div>
</div>
@endsection
