{{-- Pilihan jumlah data per halaman. Taruh di dalam <form> filter; berganti otomatis saat dipilih. --}}
@php
    $current = \App\Support\PerPage::current($paginator);
@endphp
<div class="col-auto per-page">
    <label class="form-label">Tampilkan</label>
    <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" title="Jumlah data per halaman">
        @foreach(\App\Support\PerPage::OPTIONS as $opt)
            <option value="{{ $opt }}" @selected($current === $opt)>{{ $opt === 'semua' ? 'Semua' : $opt.' baris' }}</option>
        @endforeach
    </select>
</div>
