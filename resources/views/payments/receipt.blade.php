@extends('layouts.print')
@section('title', 'Kwitansi '.$payment->receipt_no)
@section('content')
@if($payment->voided_at)<div class="void-stamp">BATAL</div>@endif
<div class="text-center mb-3">
    <h5 class="mb-0" style="letter-spacing:.2em">KWITANSI</h5>
    <div>No. {{ $payment->receipt_no }}</div>
</div>
<table class="w-100 mb-3">
    <tr><td style="width:170px">Telah terima dari</td><td>: <strong>{{ $payment->payer }}</strong></td></tr>
    @if($payment->studentNames())<tr><td>Untuk siswa</td><td>: {{ $payment->studentNames() }}
        @php $grades = $payment->lines->pluck('student.gradeLevel.code')->filter()->unique(); @endphp
        @if($grades->isNotEmpty()) ({{ $grades->implode(', ') }}) @endif</td></tr>@endif
    <tr><td>Uang sejumlah</td><td>: <strong>{{ rupiah($payment->amount) }}</strong></td></tr>
    <tr><td>Terbilang</td><td>: <em>{{ ucfirst(terbilang($payment->amount)) }} rupiah</em></td></tr>
    <tr><td>Tanggal pembayaran</td><td>: {{ tgl($payment->payment_date, 'd F Y') }}</td></tr>
    <tr><td>Metode</td><td>: {{ $payment->method?->name }} {{ $payment->reference ? '('.$payment->reference.')' : '' }}</td></tr>
</table>
<table class="table table-bordered">
    <thead class="table-light"><tr><th>#</th><th>Untuk pembayaran</th><th class="money">Jumlah</th></tr></thead>
    <tbody>
    @foreach($payment->lines as $i => $l)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $l->feeType?->name }}{{ $l->description ? ' - '.$l->description : '' }}
                @if($payment->lines->pluck('student_id')->unique()->count() > 1 && $l->student) <span class="text-muted">({{ $l->student->name }})</span>@endif
                @if($l->invoice)<span class="text-muted small"> · {{ $l->invoice->number }}</span>@endif</td>
            <td class="money">{{ rupiah($l->amount) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot><tr><th colspan="2" class="text-end">TOTAL</th><th class="money">{{ rupiah($payment->amount) }}</th></tr></tfoot>
</table>
@if($payment->notes)<div class="mb-2">Catatan: {{ $payment->notes }}</div>@endif
<div class="d-flex justify-content-between align-items-end mt-4">
    <div class="small text-muted" style="max-width:60%">{{ setting('receipt_footer') }}</div>
    <div class="text-center" style="width:220px">
        <div>{{ tgl($payment->payment_date, 'd F Y') }}</div>
        <div>Penerima,</div>
        <div style="height:60px"></div>
        <div class="border-top">{{ $payment->creator?->name ?? setting('receipt_signer') }}</div>
        <div class="small">{{ setting('receipt_signer') }}</div>
    </div>
</div>
@endsection
