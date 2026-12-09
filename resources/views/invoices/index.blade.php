@extends('layouts.app')
@section('title', 'Tagihan')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Tagihan Siswa</h1>
    @can('billing')
        <div class="ms-auto d-flex gap-2">
            <a href="{{ route('invoices.bulk') }}" class="btn btn-sm btn-outline-brand"><i class="bi bi-ui-checks"></i> Tagihan Massal</a>
            <a href="{{ route('invoices.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Buat Tagihan</a>
        </div>
    @endcan
</div>
<form class="row g-2 mb-3 align-items-end">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari no. tagihan, judul, siswa..."></div>
    <div class="col-auto"><select name="status" class="form-select form-select-sm">
        <option value="">Semua status</option>
        <option value="belum_lunas" @selected(request('status') === 'belum_lunas')>Belum lunas (semua)</option>
        @foreach(\App\Models\Invoice::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select></div>
    <div class="col-auto"><select name="year" class="form-select form-select-sm">
        <option value="">Semua TA</option>
        @foreach($years as $y)<option value="{{ $y->id }}" @selected(request('year') == $y->id)>{{ $y->name }}</option>@endforeach
    </select></div>
    <div class="col-auto"><select name="grade" class="form-select form-select-sm">
        <option value="">Semua kelas</option>
        @foreach($grades as $g)<option value="{{ $g->id }}" @selected(request('grade') == $g->id)>{{ $g->code }}</option>@endforeach
    </select></div>
    <div class="col-auto"><select name="fee" class="form-select form-select-sm">
        <option value="">Semua jenis biaya</option>
        @foreach($fees as $f)<option value="{{ $f->id }}" @selected(request('fee') == $f->id)>{{ $f->name }}</option>@endforeach
    </select></div>
    <div class="col-auto form-check ms-2"><input type="checkbox" class="form-check-input" name="overdue" value="1" id="od" @checked(request('overdue'))><label for="od" class="form-check-label small">Lewat jatuh tempo</label></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="row g-2 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body py-2 small">Total tagihan: <strong>{{ rupiah($totals->total) }}</strong></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-2 small">Dibayar: <strong class="text-success">{{ rupiah($totals->paid) }}</strong></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-2 small">Sisa: <strong class="text-danger">{{ rupiah($totals->total - $totals->paid) }}</strong></div></div></div>
</div>
<div class="card">
    <div class="table-responsive"><table class="table table-hover table-sm mb-0">
        <thead><tr><th>No. Tagihan</th><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Judul</th><th>Jatuh Tempo</th><th class="money">Total</th><th class="money">Dibayar</th><th class="money">Sisa</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr @class(['text-muted' => $inv->voided_at])>
                <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
                <td>{{ tgl($inv->issue_date) }}</td>
                <td><a href="{{ route('students.show', $inv->student_id) }}" class="text-reset">{{ $inv->student->name }}</a></td>
                <td>{{ $inv->student->gradeLevel?->code }}</td>
                <td>{{ $inv->title }}</td>
                <td @class(['text-danger fw-semibold' => $inv->isOverdue()])>{{ tgl($inv->nextDueDate()) }}</td>
                <td class="money">{{ rupiah($inv->total_amount, false) }}</td>
                <td class="money">{{ rupiah($inv->paid_amount, false) }}</td>
                <td class="money">{{ rupiah($inv->outstanding, false) }}</td>
                <td>@include('partials.status-badge', ['status' => $inv->status, 'label' => $inv->status_label])</td>
            </tr>
        @empty
            <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada tagihan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
