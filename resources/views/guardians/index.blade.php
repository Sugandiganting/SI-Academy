@extends('layouts.app')
@section('title', 'Orang Tua / Wali')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2">
    <h1 class="page-title">Orang Tua / Wali</h1>
    @can('master')<a href="{{ route('guardians.create') }}" class="btn btn-brand btn-sm ms-auto"><i class="bi bi-plus-lg"></i> Tambah</a>@endcan
</div>
<form class="row g-2 mb-3 align-items-end">
    <div class="col-md-4">@include('partials.search-input', ['placeholder' => 'Cari nama, telepon, email, atau nama anak...'])</div>
    @include('partials.per-page', ['paginator' => $guardians])
    @include('partials.search-actions')
</form>
<div class="card">
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>Ayah</th><th>Ibu</th><th>WA Tagihan</th><th>Email</th><th>Anak</th></tr></thead>
        <tbody>
        @forelse($guardians as $g)
            <tr>
                @if($g->father_name || $g->mother_name)
                    <td><a href="{{ route('guardians.show', $g) }}" class="fw-medium">{{ $g->father_name ?? '-' }}</a>
                        @if($g->father_phone)<div class="small text-muted">{{ $g->father_phone }}</div>@endif</td>
                    <td><a href="{{ route('guardians.show', $g) }}" class="fw-medium">{{ $g->mother_name ?? '-' }}</a>
                        @if($g->mother_phone)<div class="small text-muted">{{ $g->mother_phone }}</div>@endif</td>
                @else
                    <td colspan="2"><a href="{{ route('guardians.show', $g) }}" class="fw-medium">{{ $g->name }}</a> <span class="small text-muted">{{ $g->relation }}</span></td>
                @endif
                <td>{{ $g->phone ?? '-' }}</td>
                <td class="small">{!! collect($g->contactEmails())->map(fn ($e) => e($e))->implode('<br>') ?: '-' !!}</td>
                <td>@foreach($g->students as $s)<span class="badge text-bg-light border">{{ $s->nickname ?: $s->name }} {{ $s->gradeLevel?->code }}</span> @endforeach</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data orang tua.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@include('partials.pager', ['paginator' => $guardians, 'label' => 'keluarga'])
@endsection
