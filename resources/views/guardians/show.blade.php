@extends('layouts.app')
@section('title', $guardian->name)
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">{{ $guardian->name }}</h1>
    <div class="ms-auto d-flex gap-2">
        @can('payments')<a href="{{ route('payments.create', ['guardian_id' => $guardian->id]) }}" class="btn btn-sm btn-brand"><i class="bi bi-cash-coin"></i> Terima Pembayaran</a>@endcan
        @can('reminders')
            @if($guardian->whatsappNumber())
                <a href="{{ route('reminders.walink', $guardian) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i> Kirim Tagihan WA</a>
            @endif
        @endcan
        @can('master')<a href="{{ route('guardians.edit', $guardian) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>@endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body">
            <div class="fw-semibold small mb-1"><i class="bi bi-receipt"></i> Kontak Penagihan</div>
            <dl class="row mb-0 small">
                <dt class="col-5">Hubungan</dt><dd class="col-7">{{ $guardian->relation ?? '-' }}</dd>
                <dt class="col-5">WA / Telepon</dt><dd class="col-7">{{ $guardian->phone ?? '-' }} {{ $guardian->phone2 ? ' / '.$guardian->phone2 : '' }}</dd>
                <dt class="col-5">Email</dt><dd class="col-7">{!! collect($guardian->contactEmails())->map(fn ($e) => e($e))->implode('<br>') ?: '-' !!}</dd>
                <dt class="col-5">Alamat</dt><dd class="col-7">{{ $guardian->address ?? '-' }}</dd>
                <dt class="col-5">Catatan</dt><dd class="col-7">{{ $guardian->notes ?? '-' }}</dd>
            </dl>
        </div></div>
        @foreach(['father' => 'Ayah', 'mother' => 'Ibu'] as $p => $label)
            <div class="card mb-3"><div class="card-header"><i class="bi bi-person"></i> {{ $label }}</div><div class="card-body">
                @if($guardian->{$p.'_name'})
                    <dl class="row mb-0 small">
                        @foreach(\App\Models\Guardian::PARENT_FIELDS as $f => $fl)
                            <dt class="col-5">{{ $fl }}</dt><dd class="col-7">{{ $guardian->{$p.'_'.$f} ?? '-' }}</dd>
                        @endforeach
                    </dl>
                @else
                    <span class="small text-muted">Belum diisi.</span>
                @endif
            </div></div>
        @endforeach
        <div class="card mb-3">
            <div class="card-header d-flex">Anak
                @can('master')<a href="{{ route('students.create', ['guardian_id' => $guardian->id]) }}" class="ms-auto small">+ Tambah anak</a>@endcan
            </div>
            <ul class="list-group list-group-flush">
                @forelse($guardian->students as $s)
                    <li class="list-group-item d-flex">
                        <a href="{{ route('students.show', $s) }}">{{ $s->name }}</a>
                        <span class="ms-auto">{{ $s->gradeLevel?->code }} @include('partials.status-badge', ['status' => $s->status, 'label' => $s->status_label, 'colors' => \App\Models\Student::STATUS_COLORS])</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Belum ada siswa terhubung.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="card-header">Riwayat Pengingat</div>
            <ul class="list-group list-group-flush small">
                @forelse($guardian->reminders as $r)
                    <li class="list-group-item">{{ tgl($r->created_at, 'd M Y H:i') }} · {{ strtoupper($r->channel) }} · {{ $r->status }}</li>
                @empty
                    <li class="list-group-item text-muted">Belum ada.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        @php $outstanding = $invoices->sum('outstanding'); @endphp
        <div class="card mb-3">
            <div class="card-header d-flex">Tagihan Anak <span class="ms-auto">Sisa: <strong class="text-danger">{{ rupiah($outstanding) }}</strong></span></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>No.</th><th>Siswa</th><th>Judul</th><th>Jatuh Tempo</th><th class="money">Total</th><th class="money">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
                        <td>{{ $inv->student->name }}</td>
                        <td>{{ $inv->title }}</td>
                        <td>{{ tgl($inv->nextDueDate()) }}</td>
                        <td class="money">{{ rupiah($inv->total_amount) }}</td>
                        <td class="money">{{ rupiah($inv->outstanding) }}</td>
                        <td>@include('partials.status-badge', ['status' => $inv->status, 'label' => $inv->status_label])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">Belum ada tagihan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header">Pembayaran</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Tanggal</th><th>Kwitansi</th><th>Metode</th><th class="money">Jumlah</th></tr></thead>
                <tbody>
                @forelse($payments as $p)
                    <tr @class(['text-muted text-decoration-line-through' => $p->voided_at])>
                        <td>{{ tgl($p->payment_date) }}</td>
                        <td><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                        <td>{{ $p->method?->name }}</td>
                        <td class="money">{{ rupiah($p->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
