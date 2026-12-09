@extends('layouts.app')
@section('title', 'Kenaikan Kelas')
@section('content')
<h1 class="page-title mb-1">Kenaikan Kelas & Kelulusan</h1>
<p class="small text-muted mb-3">Pilih kelas asal, centang siswa yang akan diproses, lalu pilih tindakannya. Siswa yang tidak dicentang tetap di kelasnya.
    <strong>Tips:</strong> proses dari kelas tertinggi dulu (mis. G12 lulus, lalu G11 → G12, dst.) agar tidak tercampur.</p>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach($grades as $g)
        <a href="{{ route('promotion.index', ['from' => $g->id]) }}" class="btn btn-sm {{ $from?->id === $g->id ? 'btn-brand' : 'btn-outline-secondary' }}">
            {{ $g->code }} <span class="badge text-bg-light">{{ $g->students_count }}</span></a>
    @endforeach
</div>

@if($from)
<form method="post" action="{{ route('promotion.store') }}" x-data="{ action: @js($next ? 'naik' : 'lulus') }">
    @csrf
    <input type="hidden" name="from_grade_id" value="{{ $from->id }}">
    <div class="card mb-3"><div class="card-body row g-3 align-items-end">
        <div class="col-md-2"><label class="form-label">Kelas asal</label><input class="form-control" value="{{ $from->code }} - {{ $from->name }}" disabled></div>
        <div class="col-md-2"><label class="form-label required">Tindakan</label>
            <select name="action" class="form-select" x-model="action">
                @foreach(\App\Models\ClassHistory::ACTIONS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-md-2" x-show="action === 'naik' || action === 'pindah_kelas'"><label class="form-label required">Kelas tujuan</label>
            <select name="to_grade_id" class="form-select">
                @foreach($grades as $g)<option value="{{ $g->id }}" @selected($next?->id === $g->id)>{{ $g->code }} - {{ $g->name }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label">Tahun ajaran (tujuan)</label>
            <select name="academic_year_id" class="form-select">
                <option value="">-</option>
                @foreach($years as $y)<option value="{{ $y->id }}" @selected($targetYear?->id === $y->id)>{{ $y->name }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label required">Tanggal</label><input type="date" name="action_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
        <div class="col-md-2"><label class="form-label">Catatan</label><input name="notes" class="form-control"></div>
    </div></div>

    <div class="card mb-3">
        <div class="table-responsive"><table class="table table-sm table-hover mb-0">
            <thead><tr><th style="width:40px"><input type="checkbox" class="form-check-input" data-check-all=".s-check" checked></th><th>Nama</th><th>NIS</th><th>Orang Tua</th><th class="money">Sisa Tagihan</th></tr></thead>
            <tbody>
            @forelse($students as $s)
                <tr>
                    <td><input type="checkbox" class="form-check-input s-check" name="students[]" value="{{ $s->id }}" checked></td>
                    <td>{{ $s->name }}</td><td>{{ $s->nis ?? '-' }}</td><td>{{ $s->guardian?->name ?? '-' }}</td>
                    <td class="money">@php $o = $s->outstanding(); @endphp <span class="{{ $o ? 'text-danger' : 'text-muted' }}">{{ rupiah($o) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada siswa aktif di kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
    <div class="alert alert-info small">Sisa tagihan siswa tetap tercatat dan tetap bisa ditagih setelah kenaikan kelas / kelulusan (tagihan tidak hilang).</div>
    <button class="btn btn-brand" @disabled($students->isEmpty()) onclick="return confirm('Proses siswa yang dicentang?')"><i class="bi bi-check2-circle"></i> Proses</button>
</form>
@endif
@endsection
