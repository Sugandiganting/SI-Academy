{{-- Tombol Cari + Reset untuk form filter (GET).
     Opsional: $keep = parameter yang dipertahankan saat reset (mis. ['account' => 1]). --}}
@php
    $keep = $keep ?? [];
    $active = collect(request()->except(array_merge(['page', 'per_page'], array_keys($keep))))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
@endphp
<div class="col-auto d-flex gap-1 search-actions">
    <button type="submit" class="btn btn-sm btn-brand px-3"><i class="bi bi-search"></i> Cari</button>
    @if($active)
        <a href="{{ url()->current() }}{{ $keep ? '?'.http_build_query($keep) : '' }}" class="btn btn-sm btn-outline-secondary" title="Hapus semua filter"><i class="bi bi-x-lg"></i> Reset</a>
    @endif
</div>
