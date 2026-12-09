@extends('layouts.app')
@section('title', 'Data Siswa')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Data Siswa</h1>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('students.export', request()->query()) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        @can('master')
            <a href="{{ route('students.import') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-upload"></i> Impor</a>
            <a href="{{ route('students.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Tambah Siswa</a>
        @endcan
    </div>
</div>
<form class="row g-2 mb-3 align-items-end">
    <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / panggilan / NIS..."></div>
    <div class="col-auto">
        <select name="grade" class="form-select form-select-sm">
            <option value="">Semua kelas</option>
            @foreach($grades as $g)<option value="{{ $g->id }}" @selected(request('grade') == $g->id)>{{ $g->code }} - {{ $g->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-auto">
        <select name="status" class="form-select form-select-sm">
            <option value="semua" @selected($status === 'semua')>Semua status</option>
            @foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
</form>
<div class="card">
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Tgl Lahir / Umur</th><th>Orang Tua</th><th>Telepon</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($students as $s)
            <tr>
                <td>{{ $s->nis ?? '-' }}</td>
                <td><a href="{{ route('students.show', $s) }}" class="fw-medium">{{ $s->name }}</a>
                    @if($s->nickname)<div class="small text-muted">{{ $s->nickname }}</div>@endif</td>
                <td>{{ $s->gradeLevel?->code ?? '-' }}</td>
                <td>{{ $s->birth_date ? tgl($s->birth_date) : '-' }}@if($s->age)<div class="small text-muted">{{ $s->age }}</div>@endif</td>
                <td>@if($s->guardian)<a href="{{ route('guardians.show', $s->guardian) }}">{{ $s->guardian->name }}</a>@else - @endif</td>
                <td>{{ $s->guardian?->phone ?? '-' }}</td>
                <td>@include('partials.status-badge', ['status' => $s->status, 'label' => $s->status_label, 'colors' => \App\Models\Student::STATUS_COLORS])
                    @if($s->status_date)<div class="small text-muted">{{ tgl($s->status_date) }}</div>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data siswa.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-3 d-flex align-items-center"><span class="text-muted small me-auto">Total {{ $students->total() }} siswa</span>{{ $students->links() }}</div>
@endsection
