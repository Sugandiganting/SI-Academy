@extends('layouts.app')
@section('title', 'Pengingat Tagihan')
@section('content')
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">Pengingat Tagihan ke Orang Tua</h1>
    <a href="{{ route('reminders.history') }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="bi bi-clock-history"></i> Riwayat</a>
</div>
@unless($mailReady)<div class="alert alert-warning small py-2">Email belum diaktifkan. Atur SMTP di <a href="{{ route('settings.edit') }}#email">Pengaturan</a> agar bisa mengirim email.</div>@endunless
<p class="small text-muted">Kirim WhatsApp per orang tua dengan tombol <i class="bi bi-whatsapp"></i> (membuka WhatsApp Web/aplikasi dengan pesan siap kirim).
    @if($waApi) WhatsApp API aktif: Anda juga bisa mengirim massal otomatis. @else Untuk kirim WA massal otomatis, aktifkan WhatsApp API (mis. Fonnte) di Pengaturan. @endif
    Isi pesan dapat diubah di Pengaturan.</p>
<form class="row g-2 mb-3 align-items-end">
    <div class="col-auto"><label class="form-label">Kelas</label><select name="grade" class="form-select form-select-sm">
        <option value="">Semua</option>@foreach($grades as $g)<option value="{{ $g->id }}" @selected(request('grade') == $g->id)>{{ $g->code }}</option>@endforeach</select></div>
    <div class="col-auto form-check ms-2"><input type="checkbox" class="form-check-input" name="overdue" value="1" id="od" @checked(request('overdue'))><label class="form-check-label small" for="od">Hanya yang lewat jatuh tempo</label></div>
    @include('partials.per-page', ['paginator' => $rows])
    @include('partials.search-actions')
</form>

<form method="post" id="remForm">
    @csrf
    @can('reminders')
    <div class="d-flex gap-2 mb-2 flex-wrap align-items-center">
        <button formaction="{{ route('reminders.email') }}" class="btn btn-sm btn-primary" @disabled(!$mailReady) onclick="return confirm('Kirim email ke orang tua yang dicentang?')"><i class="bi bi-envelope"></i> Kirim Email (terpilih)</button>
        @if($waApi)<button formaction="{{ route('reminders.whatsapp') }}" class="btn btn-sm btn-success" onclick="return confirm('Kirim WhatsApp otomatis ke orang tua yang dicentang?')"><i class="bi bi-whatsapp"></i> Kirim WA API (terpilih)</button>@endif
        <div class="form-check ms-2"><input type="checkbox" class="form-check-input" name="overdue_only" value="1" id="oo"><label for="oo" class="form-check-label small">Hanya cantumkan nominal yang sudah jatuh tempo</label></div>
    </div>
    @endcan
    <div class="card">
        <div class="table-responsive"><table class="table table-sm table-hover mb-0">
            <thead><tr><th><input type="checkbox" class="form-check-input" data-check-all=".g-check"></th><th>Orang Tua</th><th>Anak</th><th>Telepon</th><th>Email</th><th class="money">Sisa</th><th class="money">Lewat Tempo</th><th>Terakhir diingatkan</th><th></th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td><input type="checkbox" class="form-check-input g-check" name="guardians[]" value="{{ $r->guardian->id }}"></td>
                    <td><a href="{{ route('guardians.show', $r->guardian) }}">{{ $r->guardian->name }}</a></td>
                    <td class="small">{{ $r->students->map(fn($s) => $s->name.' ('.$s->gradeLevel?->code.')')->implode(', ') }}</td>
                    <td>{{ $r->guardian->phone ?? '-' }}</td>
                    <td class="small">{!! collect($r->guardian->contactEmails())->map(fn ($e) => e($e))->implode('<br>') ?: '-' !!}</td>
                    <td class="money">{{ rupiah($r->outstanding, false) }}</td>
                    <td class="money text-danger">{{ $r->overdue ? rupiah($r->overdue, false) : '-' }}</td>
                    <td class="small">{{ $r->last ? tgl($r->last->created_at, 'd M Y').' · '.$r->last->channel : '-' }}</td>
                    <td class="text-nowrap">
                        @can('reminders')
                            @if($r->guardian->whatsappNumber())
                                <a href="{{ route('reminders.walink', $r->guardian) }}" target="_blank" class="btn btn-sm btn-success" title="Kirim lewat WhatsApp"><i class="bi bi-whatsapp"></i></a>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada orang tua dengan tagihan terbuka.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</form>
@include('partials.pager', ['paginator' => $rows, 'label' => 'orang tua'])
@if($noGuardian->isNotEmpty())
    <div class="alert alert-warning small mt-3">Siswa berikut punya tagihan tetapi belum dihubungkan ke orang tua sehingga tidak bisa diingatkan:
        {{ $noGuardian->pluck('name')->implode(', ') }}</div>
@endif
@endsection
