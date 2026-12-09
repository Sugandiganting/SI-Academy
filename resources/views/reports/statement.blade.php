@extends('layouts.print')
@section('title', 'Kartu Pembayaran '.$student->name)
@section('content')
<h5 class="text-center mb-3">KARTU PEMBAYARAN SISWA</h5>
<table class="w-100 mb-3">
    <tr><td style="width:140px">Nama Siswa</td><td>: <strong>{{ $student->name }}</strong></td><td style="width:120px">Kelas</td><td>: {{ $student->gradeLevel?->name }}</td></tr>
    <tr><td>NIS</td><td>: {{ $student->nis ?? '-' }}</td><td>Orang Tua</td><td>: {{ $student->guardian?->name ?? '-' }}</td></tr>
</table>
<h6>Tagihan</h6>
<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>No.</th><th>Tanggal</th><th>Uraian</th><th class="money">Total</th><th class="money">Dibayar</th><th class="money">Sisa</th></tr></thead>
    <tbody>
    @forelse($invoices as $inv)
        <tr><td>{{ $inv->number }}</td><td>{{ tgl($inv->issue_date) }}</td>
            <td>{{ $inv->title }}<div class="small text-muted">{{ $inv->items->map(fn($i) => $i->feeType->name.' '.rupiah($i->amount))->implode('; ') }}</div></td>
            <td class="money">{{ rupiah($inv->total_amount) }}</td><td class="money">{{ rupiah($inv->paid_amount) }}</td><td class="money">{{ rupiah($inv->outstanding) }}</td></tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted">Tidak ada tagihan.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="money">{{ rupiah($invoices->sum('total_amount')) }}</th><th class="money">{{ rupiah($invoices->sum('paid_amount')) }}</th><th class="money">{{ rupiah($invoices->sum('outstanding')) }}</th></tr></tfoot>
</table>
<h6>Riwayat Pembayaran</h6>
<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>Tanggal</th><th>Kwitansi</th><th>Untuk</th><th>Metode</th><th class="money">Jumlah</th></tr></thead>
    <tbody>
    @forelse($payments as $p)
        <tr><td>{{ tgl($p->payment_date) }}</td><td>{{ $p->receipt_no }}</td>
            <td>{{ $p->lines->map(fn($l) => $l->feeType?->name.($l->description ? ' ('.$l->description.')' : ''))->implode(', ') }}</td>
            <td>{{ $p->method?->name }}</td><td class="money">{{ rupiah($p->lines->sum('amount')) }}</td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted">Belum ada pembayaran.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr><th colspan="4" class="text-end">Total dibayar</th><th class="money">{{ rupiah($payments->sum(fn($p) => $p->lines->sum('amount'))) }}</th></tr></tfoot>
</table>
<div class="small text-muted">Dicetak {{ tgl(now(), 'd F Y H:i') }}</div>
@endsection
