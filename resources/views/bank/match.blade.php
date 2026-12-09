@extends('layouts.app')
@section('title', 'Cocokkan Mutasi')
@section('content')
<h1 class="page-title mb-3">Cocokkan Mutasi Bank</h1>
<div class="card mb-3"><div class="card-body">
    <div class="row">
        <div class="col-md-3"><div class="small text-muted">Rekening</div>{{ $tx->bankAccount->name }}</div>
        <div class="col-md-2"><div class="small text-muted">Tanggal</div>{{ tgl($tx->transaction_date) }}</div>
        <div class="col-md-5"><div class="small text-muted">Keterangan</div>{{ $tx->description }}</div>
        <div class="col-md-2"><div class="small text-muted">{{ $tx->amount_in ? 'Dana Masuk' : 'Dana Keluar' }}</div>
            <strong class="{{ $tx->amount_in ? 'text-success' : 'text-danger' }}">{{ rupiah($tx->amount_in ?: $tx->amount_out) }}</strong></div>
    </div>
</div></div>

@if($tx->amount_in)
<div class="card mb-3">
    <div class="card-header d-flex">Pilih pembayaran yang sesuai
        @can('payments')<a href="{{ route('payments.create', ['bank_transaction_id' => $tx->id]) }}" class="ms-auto btn btn-sm btn-brand"><i class="bi bi-plus"></i> Catat sebagai pembayaran baru</a>@endcan
    </div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>Tanggal</th><th>Kwitansi</th><th>Pembayar / Siswa</th><th>Metode</th><th class="money">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr @class(['table-success' => $p->amount == $tx->amount_in])>
                <td>{{ tgl($p->payment_date) }}</td><td>{{ $p->receipt_no }}</td>
                <td>{{ $p->studentNames() ?: $p->payer }}</td><td>{{ $p->method?->name }}</td>
                <td class="money">{{ rupiah($p->amount) }}</td>
                <td class="text-end"><form method="post" action="{{ route('bank.match.save', $tx) }}">@csrf
                    <input type="hidden" name="action" value="payment"><input type="hidden" name="payment_id" value="{{ $p->id }}">
                    <button class="btn btn-sm btn-outline-brand">Pilih</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada kandidat pembayaran. Gunakan tombol "Catat sebagai pembayaran baru".</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@else
<div class="card mb-3">
    <div class="card-header">Pilih pengeluaran yang sesuai</div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>Tanggal</th><th>Nomor</th><th>Kategori</th><th>Keterangan</th><th class="money">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse($expenses as $e)
            <tr @class(['table-success' => $e->amount == $tx->amount_out])>
                <td>{{ tgl($e->expense_date) }}</td><td>{{ $e->number }}</td><td>{{ $e->category?->name }}</td><td>{{ $e->description }}</td>
                <td class="money">{{ rupiah($e->amount) }}</td>
                <td class="text-end"><form method="post" action="{{ route('bank.match.save', $tx) }}">@csrf
                    <input type="hidden" name="action" value="expense"><input type="hidden" name="expense_id" value="{{ $e->id }}">
                    <button class="btn btn-sm btn-outline-brand">Pilih</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada kandidat pengeluaran.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@can('expenses')
<div class="card mb-3"><div class="card-header">Atau buat pengeluaran baru dari mutasi ini (mis. biaya admin bank)</div><div class="card-body">
    <form method="post" action="{{ route('bank.match.save', $tx) }}" class="row g-2">@csrf
        <input type="hidden" name="action" value="new_expense">
        <div class="col-md-4"><select name="expense_category_id" class="form-select form-select-sm" required>
            <option value="">- kategori -</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><input name="description" class="form-control form-control-sm" value="{{ \Illuminate\Support\Str::limit($tx->description, 250, '') }}" required></div>
        <div class="col-md-2"><button class="btn btn-sm btn-brand w-100">Buat & Cocokkan</button></div>
    </form>
</div></div>
@endcan
@endif

<div class="card"><div class="card-header">Atau tandai dengan catatan (tanpa pasangan)</div><div class="card-body">
    <form method="post" action="{{ route('bank.match.save', $tx) }}" class="row g-2">@csrf
        <input type="hidden" name="action" value="note">
        <div class="col-md-10"><input name="match_note" class="form-control form-control-sm" placeholder="mis. Bunga bank, pindah buku antar rekening, setoran tunai" required></div>
        <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Simpan</button></div>
    </form>
</div></div>
<a href="{{ url()->previous() }}" class="btn btn-light mt-3">Kembali</a>
@endsection
