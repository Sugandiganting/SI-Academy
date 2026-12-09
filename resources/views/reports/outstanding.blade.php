@extends('layouts.app')
@section('title', 'Tunggakan')
@section('content')
@include('reports._header', ['title' => 'Laporan Sisa Tagihan / Tunggakan'])
<form class="row g-2 mb-3 align-items-end no-print">
    <div class="col-auto"><label class="form-label">Tahun Ajaran</label><select name="year" class="form-select form-select-sm">
        <option value="">Semua</option>@foreach($years as $y)<option value="{{ $y->id }}" @selected($yearId == $y->id)>{{ $y->name }}</option>@endforeach</select></div>
    <div class="col-auto"><label class="form-label">Kelas</label><select name="grade" class="form-select form-select-sm">
        <option value="">Semua</option>@foreach($grades as $g)<option value="{{ $g->id }}" @selected(request('grade') == $g->id)>{{ $g->code }}</option>@endforeach</select></div>
    <div class="col-auto"><label class="form-label">Jenis Biaya</label><select name="fee" class="form-select form-select-sm">
        <option value="">Semua</option>@foreach($fees as $f)<option value="{{ $f->id }}" @selected(request('fee') == $f->id)>{{ $f->name }}</option>@endforeach</select></div>
    <div class="col-auto form-check ms-2"><input type="checkbox" class="form-check-input" name="overdue" value="1" id="od" @checked(request('overdue'))><label class="form-check-label small" for="od">Hanya yang lewat jatuh tempo</label></div>
    @include('partials.per-page', ['paginator' => $page])
    @include('partials.search-actions')
</form>
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="label">Siswa</div><div class="value">{{ $students->count() }}</div></div></div></div>
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="label">Total Sisa</div><div class="value text-danger">{{ rupiah($students->sum('outstanding')) }}</div></div></div></div>
    <div class="col-md-3"><div class="card stat-card"><div class="card-body"><div class="label">Lewat Jatuh Tempo</div><div class="value text-danger">{{ rupiah($students->sum('overdue')) }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body small py-2" style="max-height:92px;overflow:auto">
        @foreach($byGrade as $code => $g)<div class="d-flex"><span>{{ $code }} ({{ $g['count'] }})</span><span class="ms-auto">{{ rupiah($g['outstanding']) }}</span></div>@endforeach
    </div></div></div>
</div>
<div class="card">
    <div class="table-responsive"><table class="table table-sm table-hover mb-0">
        <thead><tr><th>Siswa</th><th>Kelas</th><th>Orang Tua</th><th>Telepon</th><th class="money">Total</th><th class="money">Dibayar</th><th class="money">Sisa</th><th class="money">Lewat Tempo</th><th>Jatuh Tempo Berikut</th></tr></thead>
        <tbody>
        @forelse($page as $r)
            <tr>
                <td><a href="{{ route('students.show', $r->student) }}">{{ $r->student->name }}</a></td>
                <td>{{ $r->student->gradeLevel?->code }}</td>
                <td>{{ $r->student->guardian?->name ?? '-' }}</td>
                <td>{{ $r->student->guardian?->phone ?? '-' }}</td>
                <td class="money">{{ rupiah($r->total, false) }}</td>
                <td class="money">{{ rupiah($r->paid, false) }}</td>
                <td class="money fw-semibold">{{ rupiah($r->outstanding, false) }}</td>
                <td class="money text-danger">{{ $r->overdue ? rupiah($r->overdue, false) : '-' }}</td>
                <td>{{ tgl($r->next_due) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada tunggakan. 🎉</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@include('partials.pager', ['paginator' => $page, 'label' => 'siswa'])
@endsection
