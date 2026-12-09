@extends('layouts.app')
@section('title', 'Mutasi Bank')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Mutasi Bank</h1>
    @can('bank')
        <div class="ms-auto d-flex gap-2">
            @if($account)
                <form method="post" action="{{ route('bank.automatch') }}">@csrf <input type="hidden" name="account" value="{{ $account->id }}">
                    <button class="btn btn-sm btn-outline-brand"><i class="bi bi-magic"></i> Cocokkan Otomatis</button></form>
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#addTx"><i class="bi bi-plus-lg"></i> Input Manual</button>
            @endif
            <a href="{{ route('bank.import') }}" class="btn btn-sm btn-brand"><i class="bi bi-upload"></i> Impor Mutasi</a>
        </div>
    @endcan
</div>

@if(!$account)
    <div class="alert alert-info">Belum ada rekening. Tambahkan di menu <a href="{{ route('ref.index', 'rekening') }}">Rekening Bank</a>.</div>
@else
<ul class="nav nav-tabs mb-3">
    @foreach($accounts as $a)
        <li class="nav-item"><a class="nav-link {{ $a->id === $account->id ? 'active' : '' }}" href="{{ route('bank.index', ['account' => $a->id, 'from' => $from, 'to' => $to]) }}">{{ $a->name }}</a></li>
    @endforeach
</ul>
<form class="row g-2 mb-3 align-items-end">
    <input type="hidden" name="account" value="{{ $account->id }}">
    @include('partials.period-filter')
    <div class="col-auto"><label class="form-label">Status</label><select name="match" class="form-select form-select-sm">
        <option value="">Semua</option>
        <option value="belum" @selected(request('match') === 'belum')>Belum dicocokkan</option>
        <option value="sudah" @selected(request('match') === 'sudah')>Sudah dicocokkan</option>
    </select></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Tampilkan</button></div>
</form>
@php $in = $rows->sum('amount_in'); @endphp
@php $out = $rows->sum('amount_out'); @endphp
<div class="row g-2 mb-3">
    <div class="col-md-3"><div class="card"><div class="card-body py-2 small">Saldo awal periode<br><strong>{{ rupiah($opening) }}</strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body py-2 small">Dana masuk<br><strong class="text-success">{{ rupiah($in) }}</strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body py-2 small">Dana keluar<br><strong class="text-danger">{{ rupiah($out) }}</strong></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body py-2 small">Saldo akhir<br><strong>{{ rupiah($opening + $in - $out) }}</strong></div></div></div>
</div>
<div class="card">
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="money">Dana Masuk</th><th class="money">Dana Keluar</th><th class="money">Saldo</th><th>Pencocokan</th><th></th></tr></thead>
        <tbody>
        @php $bal = $opening; @endphp
        @forelse($rows as $t)
            @php $bal += $t->amount_in - $t->amount_out; @endphp
            <tr>
                <td class="text-nowrap">{{ tgl($t->transaction_date) }}</td>
                <td class="small">{{ $t->description }} @if($t->source === 'import')<span class="badge text-bg-light border">impor</span>@endif</td>
                <td class="money text-success">{{ $t->amount_in ? rupiah($t->amount_in, false) : '' }}</td>
                <td class="money text-danger">{{ $t->amount_out ? rupiah($t->amount_out, false) : '' }}</td>
                <td class="money">{{ rupiah($bal, false) }}</td>
                <td class="small">
                    @if($t->payment)<a href="{{ route('payments.show', $t->payment) }}" class="badge text-bg-success text-decoration-none">{{ $t->payment->receipt_no }}</a>
                    @elseif($t->expense)<span class="badge text-bg-warning">{{ $t->expense->number }}</span> {{ \Illuminate\Support\Str::limit($t->expense->description, 25) }}
                    @elseif($t->match_note)<span class="badge text-bg-secondary">{{ $t->match_note }}</span>
                    @else <span class="text-danger"><i class="bi bi-exclamation-circle"></i> Belum</span>
                    @endif
                </td>
                <td class="text-end text-nowrap">
                    @can('bank')
                        @if($t->isMatched())
                            <form method="post" action="{{ route('bank.unmatch', $t) }}" class="d-inline">@csrf<button class="btn btn-sm btn-link" title="Lepas"><i class="bi bi-link-45deg"></i></button></form>
                        @else
                            <a href="{{ route('bank.match', $t) }}" class="btn btn-sm btn-outline-brand">Cocokkan</a>
                            <form method="post" action="{{ route('bank.destroy', $t) }}" class="d-inline" data-confirm="Hapus mutasi ini?">@csrf @method('delete')
                                <button class="btn btn-sm btn-link text-danger"><i class="bi bi-trash"></i></button></form>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada mutasi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="modal fade" id="addTx" tabindex="-1"><div class="modal-dialog">
    <form method="post" action="{{ route('bank.store') }}" class="modal-content">@csrf
        <input type="hidden" name="bank_account_id" value="{{ $account->id }}">
        <div class="modal-header"><h5 class="modal-title">Input Mutasi {{ $account->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
            <div class="col-md-6"><label class="form-label required">Tanggal</label><input type="date" name="transaction_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
            <div class="col-md-6"><label class="form-label">Referensi</label><input name="reference" class="form-control"></div>
            <div class="col-12"><label class="form-label required">Keterangan</label><input name="description" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Dana Masuk</label><input name="amount_in" class="form-control text-end money-input"></div>
            <div class="col-md-6"><label class="form-label">Dana Keluar</label><input name="amount_out" class="form-control text-end money-input"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-brand">Simpan</button></div>
    </form>
</div></div>
@endif
@endsection
