@extends('layouts.app')
@section('title', 'Rekap per Siswa')
@section('content')
@include('reports._header', ['title' => 'Rekap Pembayaran per Siswa'])
<form class="row g-2 mb-3 align-items-end no-print">@include('partials.period-filter')
    <div class="col-auto"><label class="form-label">Kelas</label><select name="grade" class="form-select form-select-sm">
        <option value="">Semua</option>@foreach($grades as $g)<option value="{{ $g->id }}" @selected(request('grade') == $g->id)>{{ $g->code }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div></form>
<div class="card">
    <div class="table-responsive" style="max-height:70vh"><table class="table table-sm table-bordered table-hover mb-0 small">
        <thead class="sticky-top"><tr><th>Siswa</th><th>Kelas</th>@foreach($fees as $f)<th class="money">{{ $f->name }}</th>@endforeach<th class="money">Total</th></tr></thead>
        <tbody>
        @foreach($matrix as $r)
            <tr><td class="text-nowrap"><a href="{{ route('reports.statement', $r->student) }}">{{ $r->student->name }}</a></td><td>{{ $r->student->gradeLevel?->code }}</td>
                @foreach($r->fees as $v)<td class="money {{ $v ? '' : 'text-muted' }}">{{ $v ? rupiah($v, false) : '-' }}</td>@endforeach
                <td class="money fw-semibold">{{ rupiah($r->total, false) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot class="table-light"><tr><th colspan="2">TOTAL</th>
            @foreach($fees as $f)<th class="money">{{ rupiah($matrix->sum(fn($r) => $r->fees[$f->id]), false) }}</th>@endforeach
            <th class="money">{{ rupiah($matrix->sum('total'), false) }}</th></tr></tfoot>
    </table></div>
</div>
@endsection
