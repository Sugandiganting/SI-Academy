@extends('layouts.app')
@section('title', 'Orang Tua / Wali')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2">
    <h1 class="page-title">Orang Tua / Wali</h1>
    @can('master')<a href="{{ route('guardians.create') }}" class="btn btn-brand btn-sm ms-auto"><i class="bi bi-plus-lg"></i> Tambah</a>@endcan
</div>
<form class="row g-2 mb-3">
    <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama, telepon, email, atau nama anak..."></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i> Cari</button></div>
</form>
<div class="card">
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Nama</th><th>Hubungan</th><th>Telepon</th><th>Email</th><th>Anak</th></tr></thead>
        <tbody>
        @forelse($guardians as $g)
            <tr>
                <td><a href="{{ route('guardians.show', $g) }}" class="fw-medium">{{ $g->name }}</a></td>
                <td>{{ $g->relation ?? '-' }}</td>
                <td>{{ $g->phone ?? '-' }}</td>
                <td>{{ $g->email ?? '-' }}</td>
                <td>@foreach($g->students as $s)<span class="badge text-bg-light border">{{ $s->nickname ?: $s->name }} {{ $s->gradeLevel?->code }}</span> @endforeach</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data orang tua.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-3">{{ $guardians->links() }}</div>
@endsection
