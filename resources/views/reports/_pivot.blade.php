{{-- Tabel pivot: $pivot, $months, $firstCol --}}
<div class="table-responsive"><table class="table table-sm table-bordered table-hover mb-0 small">
    <thead><tr><th>{{ $firstCol }}</th>@foreach($months as $m)<th class="money">{{ tgl($m.'-01', 'M y') }}</th>@endforeach<th class="money">Total</th></tr></thead>
    <tbody>
    @forelse($pivot['rows'] as $label => $vals)
        <tr><td class="text-nowrap">{{ $label }}</td>
            @foreach($vals as $v)<td class="money {{ $v ? '' : 'text-muted' }}">{{ $v ? rupiah($v, false) : '-' }}</td>@endforeach
            <td class="money fw-semibold">{{ rupiah(array_sum($vals), false) }}</td></tr>
    @empty
        <tr><td colspan="{{ count($months) + 2 }}" class="text-center text-muted py-3">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
    <tfoot class="table-light"><tr><th>TOTAL</th>@foreach($pivot['totals'] as $v)<th class="money">{{ rupiah($v, false) }}</th>@endforeach<th class="money">{{ rupiah($pivot['grand'], false) }}</th></tr></tfoot>
</table></div>
