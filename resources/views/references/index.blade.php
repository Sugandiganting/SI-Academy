@extends('layouts.app')
@section('title', $cfg['title'])
@section('content')
<div class="d-flex align-items-center mb-3">
    <h1 class="page-title">{{ $cfg['title'] }}</h1>
    @if($canEdit)
        <button class="btn btn-brand btn-sm ms-auto" onclick="openRefModal(null)"><i class="bi bi-plus-lg"></i> Tambah</button>
    @endif
</div>
@if(!empty($cfg['help']))<p class="text-muted small"><i class="bi bi-info-circle"></i> {{ $cfg['help'] }}</p>@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                @foreach($cfg['fields'] as $name => $f)<th @class(['money' => $f['type'] === 'money'])>{{ $f['label'] }}</th>@endforeach
                @foreach($cfg['count'] ?? [] as $label)<th class="text-end">{{ $label }}</th>@endforeach
                @if($canEdit)<th class="text-end">Aksi</th>@endif
            </tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($cfg['fields'] as $name => $f)
                        <td @class(['money' => $f['type'] === 'money'])>
                            @switch($f['type'])
                                @case('checkbox') {!! $row->$name ? '<span class="badge text-bg-success">Ya</span>' : '<span class="badge text-bg-light">Tidak</span>' !!} @break
                                @case('money') {{ rupiah($row->$name) }} @break
                                @case('date') {{ tgl($row->$name) }} @break
                                @case('select') {{ $f['options'][$row->$name] ?? $row->$name ?? '-' }} @break
                                @default {{ $row->$name ?? '-' }}
                            @endswitch
                        </td>
                    @endforeach
                    @foreach($cfg['count'] ?? [] as $rel => $label)<td class="text-end">{{ $row->{$rel.'_count'} }}</td>@endforeach
                    @if($canEdit)
                        <td class="text-end text-nowrap">
                            @php $json = collect($cfg['fields'])->mapWithKeys(fn($f, $n) => [$n => $f['type'] === 'date' ? optional($row->$n)->format('Y-m-d') : ($f['type'] === 'money' ? number_format((int)$row->$n, 0, ',', '.') : $row->$n)]); @endphp
                            <button class="btn btn-sm btn-outline-secondary" onclick='openRefModal({{ $row->id }}, @json($json))'><i class="bi bi-pencil"></i></button>
                            <form method="post" action="{{ route('ref.destroy', [$type, $row->id]) }}" class="d-inline" data-confirm="Hapus data ini?">
                                @csrf @method('delete')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="20" class="text-center text-muted py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canEdit)
<div class="modal fade" id="refModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="refForm" data-store="{{ route('ref.store', $type) }}" data-update="{{ url('referensi/'.$type) }}">
            @csrf
            <input type="hidden" name="_method" value="post" id="refMethod">
            <div class="modal-header"><h5 class="modal-title" id="refTitle">{{ $cfg['title'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                @foreach($cfg['fields'] as $name => $f)
                    <div class="mb-3">
                        @if($f['type'] === 'checkbox')
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" name="{{ $name }}" value="1" id="f_{{ $name }}" data-field="{{ $name }}" checked>
                                <label class="form-check-label" for="f_{{ $name }}">{{ $f['label'] }}</label>
                            </div>
                        @else
                            <label class="form-label {{ in_array('required', $f['rules'] ?? []) ? 'required' : '' }}">{{ $f['label'] }}</label>
                            @if($f['type'] === 'select')
                                <select name="{{ $name }}" class="form-select" data-field="{{ $name }}">
                                    <option value="">- pilih -</option>
                                    @foreach($f['options'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                </select>
                            @else
                                <input type="{{ $f['type'] === 'money' ? 'text' : $f['type'] }}" name="{{ $name }}" data-field="{{ $name }}"
                                       class="form-control {{ $f['type'] === 'money' ? 'money-input text-end' : '' }}"
                                       placeholder="{{ $f['placeholder'] ?? '' }}" {{ $f['type'] === 'money' ? 'inputmode=numeric' : '' }}>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-brand">Simpan</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
function openRefModal(id, data) {
    const form = document.getElementById('refForm');
    form.action = id ? form.dataset.update + '/' + id : form.dataset.store;
    document.getElementById('refMethod').value = id ? 'put' : 'post';
    document.getElementById('refTitle').textContent = (id ? 'Ubah ' : 'Tambah ') + @json($cfg['title']);
    form.querySelectorAll('[data-field]').forEach(el => {
        const v = data ? data[el.dataset.field] : null;
        if (el.type === 'checkbox') el.checked = data ? !!v : true;
        else el.value = v ?? (el.dataset.field === 'sort_order' ? {{ ($rows->max('sort_order') ?? 0) + 1 }} : '');
    });
    bootstrap.Modal.getOrCreateInstance(document.getElementById('refModal')).show();
}
</script>
@endpush
@endif
@endsection
