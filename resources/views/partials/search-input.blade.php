{{-- Kotak pencarian teks dengan ikon. Parameter: $placeholder, $label (opsional), $name (default q) --}}
@php $name = $name ?? 'q'; @endphp
@isset($label)<label class="form-label">{{ $label }}</label>@endisset
<div class="input-group input-group-sm">
    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
    <input type="search" name="{{ $name }}" value="{{ request($name) }}" class="form-control" placeholder="{{ $placeholder ?? 'Cari...' }}" autocomplete="off">
</div>
