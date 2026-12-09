{{-- Ringkasan "Menampilkan x–y dari N" + nomor halaman. Parameter: $paginator, $label (opsional) --}}
@php
    $label = $label ?? 'data';
    $isAll = \App\Support\PerPage::current($paginator) === 'semua';
@endphp
<div class="mt-3 d-flex align-items-center flex-wrap gap-2 pager no-print">
    <span class="text-muted small me-auto">
        @if($paginator->total() === 0)
            Tidak ada {{ $label }}.
        @elseif($paginator->count() === 0)
            Halaman {{ $paginator->currentPage() }} kosong.
            <a href="{{ $paginator->url(1) }}">Kembali ke halaman 1</a>
            (total {{ number_format($paginator->total(), 0, ',', '.') }} {{ $label }})
        @elseif($isAll || ! $paginator->hasPages())
            Menampilkan semua <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> {{ $label }}
        @else
            Menampilkan <strong>{{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }}</strong>
            dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> {{ $label }}
        @endif
    </span>
    @if($paginator->hasPages())
        {{ $paginator->onEachSide(1)->links('partials.pagination-links') }}
    @endif
</div>
