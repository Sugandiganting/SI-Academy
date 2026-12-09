@extends('layouts.app')
@section('title', $student->name)
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <div>
        <h1 class="page-title">{{ $student->name }}</h1>
        <div class="text-muted small">{{ $student->nis ? 'NIS '.$student->nis.' · ' : '' }}{{ $student->gradeLevel?->name ?? 'Tanpa kelas' }}
            · @include('partials.status-badge', ['status' => $student->status, 'label' => $student->status_label, 'colors' => \App\Models\Student::STATUS_COLORS])
            @if($student->status_date) {{ tgl($student->status_date) }} @endif</div>
    </div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
        <a href="{{ route('reports.statement', $student) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-text"></i> Kartu Pembayaran</a>
        @can('billing')<a href="{{ route('invoices.create', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-brand"><i class="bi bi-receipt"></i> Buat Tagihan</a>@endcan
        @can('payments')<a href="{{ route('payments.create', ['student_id' => $student->id]) }}" class="btn btn-sm btn-brand"><i class="bi bi-cash-coin"></i> Terima Pembayaran</a>@endcan
        @can('master')
            <a href="{{ route('students.edit', $student) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
            <form method="post" action="{{ route('students.destroy', $student) }}" data-confirm="Hapus siswa ini?">@csrf @method('delete')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        @endcan
    </div>
</div>

@php $totalBilled = $invoices->whereNull('voided_at')->sum('total_amount'); @endphp
@php $totalPaid = $invoices->whereNull('voided_at')->sum('paid_amount'); @endphp
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="label">Total Tagihan</div><div class="value">{{ rupiah($totalBilled) }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="label">Sudah Dibayar</div><div class="value text-success">{{ rupiah($totalPaid) }}</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="label">Sisa Tagihan</div><div class="value text-danger">{{ rupiah($totalBilled - $totalPaid) }}</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header">Profil</div><div class="card-body">
            <dl class="row small mb-0">
                <dt class="col-5">Panggilan</dt><dd class="col-7">{{ $student->nickname ?? '-' }}</dd>
                <dt class="col-5">Jenis Kelamin</dt><dd class="col-7">{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$student->gender] ?? '-' }}</dd>
                <dt class="col-5">Tempat, Tgl Lahir</dt><dd class="col-7">{{ $student->birth_place ?? '-' }}, {{ tgl($student->birth_date) }}</dd>
                <dt class="col-5">Umur</dt><dd class="col-7">{{ $student->age ?? '-' }}</dd>
                <dt class="col-5">NIK</dt><dd class="col-7">{{ $student->nik ?? '-' }}</dd>
                <dt class="col-5">Kewarganegaraan</dt><dd class="col-7">{{ $student->nationality ?? '-' }}</dd>
                <dt class="col-5">Agama</dt><dd class="col-7">{{ $student->religion ?? '-' }}</dd>
                <dt class="col-5">Anak ke- / Saudara</dt><dd class="col-7">{{ $student->child_number ?? '-' }} / {{ $student->siblings_count ?? '-' }}</dd>
                <dt class="col-5">Tanggal Masuk</dt><dd class="col-7">{{ tgl($student->enrolled_at) }}</dd>
                <dt class="col-5">Alamat</dt><dd class="col-7">{{ $student->address ?? '-' }}</dd>
                @if($student->status_note)<dt class="col-5">Ket. Status</dt><dd class="col-7">{{ $student->status_note }}</dd>@endif
                <dt class="col-5">Catatan</dt><dd class="col-7">{{ $student->notes ?? '-' }}</dd>
            </dl>
        </div></div>
        <div class="card mb-3"><div class="card-header">Kesehatan & Kontak Darurat</div><div class="card-body">
            <dl class="row small mb-0">
                <dt class="col-5">Alergi / Kesehatan</dt><dd class="col-7" style="white-space:pre-line">{{ $student->allergies ?? '-' }}</dd>
                <dt class="col-5">Tinggi / Berat</dt><dd class="col-7">{{ $student->height_cm ? $student->height_cm.' cm' : '-' }} / {{ $student->weight_kg ? $student->weight_kg.' kg' : '-' }}</dd>
                <dt class="col-5">Lingkar Kepala</dt><dd class="col-7">{{ $student->head_circumference_cm ? $student->head_circumference_cm.' cm' : '-' }}</dd>
                <dt class="col-5">Kontak Darurat</dt><dd class="col-7">{{ $student->emergency_contact ?? '-' }}{{ $student->emergency_relation ? ' ('.$student->emergency_relation.')' : '' }}</dd>
            </dl>
        </div></div>
        <div class="card mb-3"><div class="card-header">Orang Tua / Penanggung Tagihan</div><div class="card-body small">
            @if($student->guardian)
                @php $gd = $student->guardian; @endphp
                @foreach(['father' => 'Ayah', 'mother' => 'Ibu'] as $p => $label)
                    @if($gd->{$p.'_name'})
                        <div class="mb-2"><span class="text-muted">{{ $label }}:</span> <strong>{{ $gd->{$p.'_name'} }}</strong>
                            @if($gd->{$p.'_phone'})<div><i class="bi bi-telephone"></i> {{ $gd->{$p.'_phone'} }}</div>@endif
                            @if($gd->{$p.'_email'})<div><i class="bi bi-envelope"></i> {{ $gd->{$p.'_email'} }}</div>@endif
                            @if($gd->{$p.'_occupation'})<div><i class="bi bi-briefcase"></i> {{ $gd->{$p.'_occupation'} }}</div>@endif
                        </div>
                    @endif
                @endforeach
                <div class="border-top pt-2">Kontak tagihan: <a href="{{ route('guardians.show', $gd) }}" class="fw-semibold">{{ $gd->name }}</a>
                    <div><i class="bi bi-telephone"></i> {{ $gd->phone ?? '-' }} · <i class="bi bi-envelope"></i> {{ $gd->email ?? '-' }}</div></div>
                @if($student->guardian->students->count() > 1)
                    <div class="mt-2 text-muted">Saudara: {{ $student->guardian->students->where('id', '!=', $student->id)->pluck('name')->implode(', ') }}</div>
                @endif
            @else
                <span class="text-muted">Belum dihubungkan ke orang tua.</span>
            @endif
        </div></div>
        <div class="card"><div class="card-header">Riwayat Kelas</div>
            <ul class="list-group list-group-flush small">
                @forelse($student->classHistories as $h)
                    <li class="list-group-item">{{ tgl($h->action_date) }} · <strong>{{ \App\Models\ClassHistory::ACTIONS[$h->action] ?? $h->action }}</strong>
                        {{ $h->fromGrade?->code }} → {{ $h->toGrade?->code ?? '-' }} {{ $h->academicYear ? '('.$h->academicYear->name.')' : '' }}</li>
                @empty
                    <li class="list-group-item text-muted">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Tagihan</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>No.</th><th>Judul</th><th>TA</th><th>Jatuh Tempo</th><th class="money">Total</th><th class="money">Dibayar</th><th class="money">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($invoices as $inv)
                    <tr @class(['text-muted' => $inv->voided_at])>
                        <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
                        <td>{{ $inv->title }}</td>
                        <td>{{ $inv->academicYear?->name }}</td>
                        <td @class(['text-danger' => $inv->isOverdue()])>{{ tgl($inv->nextDueDate()) }}</td>
                        <td class="money">{{ rupiah($inv->total_amount) }}</td>
                        <td class="money">{{ rupiah($inv->paid_amount) }}</td>
                        <td class="money">{{ rupiah($inv->outstanding) }}</td>
                        <td>@include('partials.status-badge', ['status' => $inv->status, 'label' => $inv->status_label])</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">Belum ada tagihan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card"><div class="card-header">Riwayat Pembayaran</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Tanggal</th><th>Kwitansi</th><th>Metode</th><th>Keterangan</th><th class="money">Jumlah</th></tr></thead>
                <tbody>
                @forelse($payments as $p)
                    <tr @class(['text-muted text-decoration-line-through' => $p->voided_at])>
                        <td>{{ tgl($p->payment_date) }}</td>
                        <td><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                        <td>{{ $p->method?->name ?? '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($p->notes, 40) }}</td>
                        <td class="money">{{ rupiah($p->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
