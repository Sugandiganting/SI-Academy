@extends('layouts.app')
@section('title', 'Tagihan '.$invoice->number)
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <div>
        <h1 class="page-title">Tagihan {{ $invoice->number }}</h1>
        <div class="text-muted small">{{ $invoice->title }} · @include('partials.status-badge', ['status' => $invoice->status, 'label' => $invoice->status_label])</div>
    </div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</a>
        @if(!$invoice->voided_at)
            @can('payments')
                @if($invoice->outstanding > 0)
                    <a href="{{ route('payments.create', ['student_id' => $invoice->student_id, 'invoice_id' => $invoice->id]) }}" class="btn btn-sm btn-brand"><i class="bi bi-cash-coin"></i> Terima Pembayaran</a>
                @endif
            @endcan
            @can('billing')
                <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
                @if($invoice->paid_amount == 0)
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidModal"><i class="bi bi-x-circle"></i> Batalkan</button>
                @endif
            @endcan
        @endif
    </div>
</div>

@if($invoice->voided_at)
    <div class="alert alert-secondary">Tagihan dibatalkan pada {{ tgl($invoice->voided_at, 'd M Y H:i') }}. Alasan: {{ $invoice->void_reason }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body small">
            <dl class="row mb-0">
                <dt class="col-5">Siswa</dt><dd class="col-7"><a href="{{ route('students.show', $invoice->student) }}">{{ $invoice->student->name }}</a></dd>
                <dt class="col-5">Kelas</dt><dd class="col-7">{{ $invoice->gradeLevel?->name ?? $invoice->student->gradeLevel?->name ?? '-' }}</dd>
                <dt class="col-5">Orang Tua</dt><dd class="col-7">@if($invoice->student->guardian)<a href="{{ route('guardians.show', $invoice->student->guardian) }}">{{ $invoice->student->guardian->name }}</a>@else - @endif</dd>
                <dt class="col-5">Tahun Ajaran</dt><dd class="col-7">{{ $invoice->academicYear?->name ?? '-' }}</dd>
                <dt class="col-5">Tanggal</dt><dd class="col-7">{{ tgl($invoice->issue_date) }}</dd>
                <dt class="col-5">Jatuh Tempo</dt><dd class="col-7">{{ tgl($invoice->due_date) }}</dd>
                <dt class="col-5">Skema</dt><dd class="col-7">{{ $invoice->payment_scheme ?? '-' }}</dd>
                <dt class="col-5">Catatan</dt><dd class="col-7">{{ $invoice->notes ?? '-' }}</dd>
                <dt class="col-5">Dibuat oleh</dt><dd class="col-7">{{ $invoice->creator?->name ?? '-' }}</dd>
            </dl>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between"><span>Total</span><strong>{{ rupiah($invoice->total_amount) }}</strong></div>
            <div class="d-flex justify-content-between text-success"><span>Dibayar</span><strong>{{ rupiah($invoice->paid_amount) }}</strong></div>
            <hr class="my-2">
            <div class="d-flex justify-content-between text-danger fs-5"><span>Sisa</span><strong>{{ rupiah($invoice->outstanding) }}</strong></div>
            @if($invoice->overdueAmount() > 0)<div class="small text-danger mt-1">Lewat jatuh tempo: {{ rupiah($invoice->overdueAmount()) }}</div>@endif
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Rincian Biaya</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Jenis Biaya</th><th>Keterangan</th><th class="text-end">Qty</th><th class="money">Harga</th><th class="text-end">Disc</th><th class="money">Subtotal</th><th class="money">Dibayar</th><th class="money">Sisa</th></tr></thead>
                <tbody>
                @foreach($invoice->items as $it)
                    <tr>
                        <td>{{ $it->feeType->name }}</td>
                        <td>{{ $it->description }} @if($it->service_date)<span class="text-muted">({{ tgl($it->service_date) }})</span>@endif</td>
                        <td class="text-end">{{ $it->quantity + 0 }}</td>
                        <td class="money">{{ rupiah($it->unit_price, false) }}</td>
                        <td class="text-end">@if($it->discount_amount){{ $it->discount_percent + 0 }}%<div class="small text-muted">{{ $it->discount_note }}</div>@else - @endif</td>
                        <td class="money">{{ rupiah($it->amount, false) }}</td>
                        <td class="money text-success">{{ rupiah($it->paid_amount, false) }}</td>
                        <td class="money">{{ rupiah($it->outstanding, false) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>

        @if($invoice->installments->isNotEmpty())
        <div class="card mb-3"><div class="card-header">Jadwal Cicilan</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>#</th><th>Cicilan</th><th>Jatuh Tempo</th><th class="money">Jumlah</th><th class="money">Terbayar</th><th class="money">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($invoice->installmentSchedule() as $row)
                    <tr @class(['table-danger' => $row['overdue']])>
                        <td>{{ $row['installment']->sequence }}</td>
                        <td>{{ $row['installment']->label }}</td>
                        <td>{{ tgl($row['installment']->due_date) }}</td>
                        <td class="money">{{ rupiah($row['installment']->amount, false) }}</td>
                        <td class="money">{{ rupiah($row['paid'], false) }}</td>
                        <td class="money">{{ rupiah($row['outstanding'], false) }}</td>
                        <td>@include('partials.status-badge', ['status' => $row['status'], 'label' => \App\Models\Invoice::STATUSES[$row['status']]]) @if($row['overdue'])<span class="badge text-bg-danger">Terlambat</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
        @endif

        <div class="card"><div class="card-header">Pembayaran untuk Tagihan Ini</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Tanggal</th><th>Kwitansi</th><th>Metode</th><th class="money">Jumlah</th></tr></thead>
                <tbody>
                @forelse($payments as $row)
                    <tr @class(['text-muted text-decoration-line-through' => $row['payment']->voided_at])>
                        <td>{{ tgl($row['payment']->payment_date) }}</td>
                        <td><a href="{{ route('payments.show', $row['payment']) }}">{{ $row['payment']->receipt_no }}</a></td>
                        <td>{{ $row['payment']->method?->name }}</td>
                        <td class="money">{{ rupiah($row['amount']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center py-3">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<div class="modal fade" id="voidModal" tabindex="-1"><div class="modal-dialog">
    <form method="post" action="{{ route('invoices.void', $invoice) }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Batalkan Tagihan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><label class="form-label required">Alasan pembatalan</label><input name="reason" class="form-control" required></div>
        <div class="modal-footer"><button class="btn btn-danger">Batalkan Tagihan</button></div>
    </form>
</div></div>
@endsection
