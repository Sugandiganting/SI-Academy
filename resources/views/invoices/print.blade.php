@extends('layouts.print')
@section('title', 'Tagihan '.$invoice->number)
@section('content')
@if($invoice->voided_at)<div class="void-stamp">BATAL</div>@endif
<div class="d-flex justify-content-between mb-3">
    <div>
        <h5 class="mb-0">TAGIHAN / INVOICE</h5>
        <div>No: <strong>{{ $invoice->number }}</strong></div>
        <div>Tanggal: {{ tgl($invoice->issue_date, 'd F Y') }}</div>
        @if($invoice->due_date)<div>Jatuh tempo: {{ tgl($invoice->due_date, 'd F Y') }}</div>@endif
    </div>
    <div class="text-end">
        <div>Kepada Yth.</div>
        <div><strong>{{ $invoice->student->guardian?->name ?? 'Orang Tua/Wali' }}</strong></div>
        <div>Orang tua dari: {{ $invoice->student->name }}</div>
        <div>Kelas: {{ $invoice->student->gradeLevel?->name }} · TA {{ $invoice->academicYear?->name }}</div>
    </div>
</div>
<div class="mb-2"><strong>{{ $invoice->title }}</strong> @if($invoice->payment_scheme)({{ $invoice->payment_scheme }})@endif</div>
<table class="table table-bordered">
    <thead class="table-light"><tr><th>#</th><th>Uraian</th><th class="money">Jumlah</th><th class="money">Diskon</th><th class="money">Subtotal</th></tr></thead>
    <tbody>
    @foreach($invoice->items as $i => $it)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $it->feeType->name }}{{ $it->description ? ' - '.$it->description : '' }}{{ $it->quantity != 1 ? ' ('.($it->quantity + 0).' x '.rupiah($it->unit_price).')' : '' }}</td>
            <td class="money">{{ rupiah($it->gross) }}</td>
            <td class="money">{{ $it->discount_amount ? '('.($it->discount_percent + 0).'%) '.rupiah($it->discount_amount) : '-' }}</td>
            <td class="money">{{ rupiah($it->amount) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr><th colspan="4" class="text-end">Total</th><th class="money">{{ rupiah($invoice->total_amount) }}</th></tr>
        <tr><th colspan="4" class="text-end">Sudah dibayar</th><th class="money">{{ rupiah($invoice->paid_amount) }}</th></tr>
        <tr><th colspan="4" class="text-end">Sisa yang harus dibayar</th><th class="money">{{ rupiah($invoice->outstanding) }}</th></tr>
    </tfoot>
</table>
@if($invoice->installments->isNotEmpty())
    <div class="mb-1"><strong>Jadwal Cicilan</strong></div>
    <table class="table table-bordered" style="max-width:520px">
        <thead class="table-light"><tr><th>Cicilan</th><th>Jatuh Tempo</th><th class="money">Jumlah</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($invoice->installmentSchedule() as $row)
            <tr><td>{{ $row['installment']->label }}</td><td>{{ tgl($row['installment']->due_date) }}</td>
                <td class="money">{{ rupiah($row['installment']->amount) }}</td><td>{{ \App\Models\Invoice::STATUSES[$row['status']] }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
@if($invoice->notes)<p><em>Catatan: {{ $invoice->notes }}</em></p>@endif
<div class="d-flex justify-content-end mt-4">
    <div class="text-center" style="width:220px">
        <div>{{ tgl(now(), 'd F Y') }}</div>
        <div style="height:60px"></div>
        <div class="border-top">{{ setting('receipt_signer') }}</div>
    </div>
</div>
@endsection
