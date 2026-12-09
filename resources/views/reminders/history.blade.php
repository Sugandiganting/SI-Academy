@extends('layouts.app')
@section('title', 'Riwayat Pengingat')
@section('content')
<h1 class="page-title mb-3">Riwayat Pengingat</h1>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Waktu</th><th>Orang Tua</th><th>Kanal</th><th>Tujuan</th><th class="money">Nominal</th><th>Status</th><th>Oleh</th></tr></thead>
    <tbody>
    @forelse($reminders as $r)
        <tr>
            <td class="text-nowrap">{{ tgl($r->created_at, 'd M Y H:i') }}</td>
            <td>{{ $r->guardian?->name }}</td>
            <td>{{ $r->channel === 'email' ? 'Email' : 'WhatsApp' }}</td>
            <td>{{ $r->recipient }}</td>
            <td class="money">{{ rupiah($r->outstanding_amount) }}</td>
            <td>@php $c = ['terkirim' => 'success', 'gagal' => 'danger', 'link_dibuka' => 'info'][$r->status] ?? 'secondary'; @endphp
                <span class="badge text-bg-{{ $c }}">{{ str_replace('_', ' ', $r->status) }}</span>
                @if($r->error)<div class="small text-danger">{{ $r->error }}</div>@endif</td>
            <td>{{ $r->sender?->name }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $reminders->links() }}</div>
@endsection
