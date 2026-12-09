@extends('layouts.app')
@section('title', 'Pembayaran '.$payment->receipt_no)
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <div>
        <h1 class="page-title">Kwitansi {{ $payment->receipt_no }}</h1>
        <div class="text-muted small">{{ tgl($payment->payment_date, 'd F Y') }} · {{ $payment->method?->name }}</div>
    </div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="btn btn-sm btn-brand"><i class="bi bi-printer"></i> Cetak Kwitansi</a>
        @can('payments')
            @if(!$payment->voided_at)
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#sendModal"><i class="bi bi-envelope"></i> Kirim Email</button>
                @php $wa = $payment->guardian?->whatsappNumber() ?? $payment->student?->guardian?->whatsappNumber(); @endphp
                @if($wa)
                    @php $waText = "Terima kasih, pembayaran telah kami terima.\nNo. Kwitansi: {$payment->receipt_no}\nTanggal: ".tgl($payment->payment_date)."\nJumlah: ".rupiah($payment->amount)."\nUntuk: ".($payment->studentNames() ?: $payment->payer)."\n\n".setting('school_name'); @endphp
                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($waText) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i> Kirim WA</a>
                @endif
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidModal"><i class="bi bi-x-circle"></i> Batalkan</button>
            @endif
        @endcan
    </div>
</div>
@if($payment->voided_at)
    <div class="alert alert-secondary">Pembayaran dibatalkan pada {{ tgl($payment->voided_at, 'd M Y H:i') }} oleh {{ $payment->voider?->name }}. Alasan: {{ $payment->void_reason }}</div>
@endif
<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-body small">
        <dl class="row mb-0">
            <dt class="col-5">Pembayar</dt><dd class="col-7">{{ $payment->payer }}</dd>
            <dt class="col-5">Siswa</dt><dd class="col-7">{{ $payment->studentNames() ?: '-' }}</dd>
            <dt class="col-5">Metode</dt><dd class="col-7">{{ $payment->method?->name }}</dd>
            <dt class="col-5">Referensi</dt><dd class="col-7">{{ $payment->reference ?? '-' }}</dd>
            <dt class="col-5">Catatan</dt><dd class="col-7">{{ $payment->notes ?? '-' }}</dd>
            <dt class="col-5">Dicatat oleh</dt><dd class="col-7">{{ $payment->creator?->name ?? '-' }} <div class="text-muted">{{ tgl($payment->created_at, 'd M Y H:i') }}</div></dd>
            <dt class="col-5">Mutasi bank</dt><dd class="col-7">
                @forelse($payment->bankTransactions as $bt)
                    <span class="badge text-bg-success">Cocok: {{ $bt->bankAccount->name }} {{ tgl($bt->transaction_date) }}</span>
                @empty <span class="text-muted">Belum dicocokkan</span> @endforelse
            </dd>
        </dl>
    </div></div></div>
    <div class="col-lg-8"><div class="card">
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Siswa</th><th>Jenis Biaya</th><th>Keterangan</th><th>Tagihan</th><th class="money">Jumlah</th></tr></thead>
            <tbody>
            @foreach($payment->lines as $l)
                <tr>
                    <td>{{ $l->student?->name ?? '-' }}</td>
                    <td>{{ $l->feeType?->name }}</td>
                    <td>{{ $l->description }}</td>
                    <td>@if($l->invoice)<a href="{{ route('invoices.show', $l->invoice) }}">{{ $l->invoice->number }}</a>@else <span class="text-muted">tanpa tagihan</span>@endif</td>
                    <td class="money">{{ rupiah($l->amount) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><th colspan="4" class="text-end">Total</th><th class="money">{{ rupiah($payment->amount) }}</th></tr></tfoot>
        </table></div>
    </div></div>
</div>

<div class="modal fade" id="voidModal" tabindex="-1"><div class="modal-dialog">
    <form method="post" action="{{ route('payments.void', $payment) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Batalkan Pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="small text-muted">Pembayaran tidak dihapus, hanya ditandai batal (tetap tercatat untuk audit). Sisa tagihan akan kembali seperti sebelum pembayaran ini.</p>
            <label class="form-label required">Alasan pembatalan</label><input name="reason" class="form-control" required></div>
        <div class="modal-footer"><button class="btn btn-danger">Batalkan Pembayaran</button></div>
    </form>
</div></div>
<div class="modal fade" id="sendModal" tabindex="-1"><div class="modal-dialog">
    <form method="post" action="{{ route('payments.send', $payment) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Kirim Kwitansi via Email</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><label class="form-label">Email tujuan</label>
            <input type="email" name="email" class="form-control" value="{{ $payment->guardian?->email ?? $payment->student?->guardian?->email }}" required></div>
        <div class="modal-footer"><button class="btn btn-brand">Kirim</button></div>
    </form>
</div></div>
@endsection
