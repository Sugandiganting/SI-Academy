@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
<h1 class="page-title mb-3">Log Aktivitas</h1>
<form class="row g-2 mb-3 align-items-end">
    <div class="col-auto"><select name="user" class="form-select form-select-sm"><option value="">Semua pengguna</option>
        @foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    <div class="col-auto"><select name="type" class="form-select form-select-sm"><option value="">Semua data</option>
        @foreach($types as $t)<option @selected(request('type') === $t)>{{ $t }}</option>@endforeach</select></div>
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari keterangan..."></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0 small">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Perubahan</th></tr></thead>
    <tbody>
    @forelse($logs as $l)
        <tr>
            <td class="text-nowrap">{{ tgl($l->created_at, 'd M Y H:i') }}</td>
            <td>{{ $l->user?->name ?? 'Sistem' }}</td>
            <td><span class="badge text-bg-{{ ['tambah' => 'success', 'ubah' => 'warning', 'hapus' => 'danger'][$l->action] ?? 'secondary' }}">{{ $l->action }}</span></td>
            <td>{{ $l->description ?? $l->auditable_type.' #'.$l->auditable_id }}</td>
            <td style="max-width:520px">
                @if($l->action === 'ubah')
                    @foreach($l->new_values ?? [] as $k => $v)
                        <div><code>{{ $k }}</code>: <span class="text-danger">{{ \Illuminate\Support\Str::limit(is_scalar($l->old_values[$k] ?? null) ? $l->old_values[$k] : json_encode($l->old_values[$k] ?? null), 60) }}</span>
                            → <span class="text-success">{{ \Illuminate\Support\Str::limit(is_scalar($v) ? $v : json_encode($v), 60) }}</span></div>
                    @endforeach
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
