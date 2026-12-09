{{-- $title, $exportable --}}
<div class="d-flex align-items-center mb-3 gap-2 flex-wrap">
    <h1 class="page-title">{{ $title }}</h1>
    <div class="ms-auto d-flex gap-2">
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer"></i> Cetak</button>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-sm btn-outline-success no-print"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
    </div>
</div>
