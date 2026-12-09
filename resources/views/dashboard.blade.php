@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="d-flex align-items-center mb-3">
    <h1 class="page-title">Dashboard</h1>
    <span class="ms-2 text-muted">Tahun ajaran {{ $year?->name ?? '-' }}</span>
</div>

<div class="row g-3 mb-3">
    @php
        $cards = [
            ['Total Tagihan', rupiah($summary['billed']), 'bi-receipt', 'primary', route('invoices.index')],
            ['Sudah Dibayar', rupiah($summary['paid']), 'bi-check2-circle', 'success', route('payments.index')],
            ['Sisa Tagihan', rupiah($summary['outstanding']), 'bi-exclamation-circle', 'danger', route('reports.outstanding')],
            ['Pemasukan Bulan Ini', rupiah($summary['income_month']), 'bi-cash-stack', 'success', route('reports.income')],
            ['Pengeluaran Bulan Ini', rupiah($summary['expense_month']), 'bi-wallet2', 'warning', route('expenses.index')],
            ['Siswa Aktif', number_format($activeStudents, 0, ',', '.'), 'bi-people', 'info', route('students.index')],
        ];
    @endphp
    @foreach($cards as [$label, $value, $icon, $color, $link])
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ $link }}" class="text-decoration-none text-reset">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="d-flex justify-content-between"><span class="label">{{ $label }}</span><i class="bi {{ $icon }} text-{{ $color }}"></i></div>
                    <div class="value text-{{ $color }}" style="font-size:1.15rem">{{ $value }}</div>
                </div></div>
            </a>
        </div>
    @endforeach
</div>

@if($summary['billed'] > 0)
    @php $pct = round($summary['paid'] / max(1, $summary['billed']) * 100, 1); @endphp
    <div class="card mb-3"><div class="card-body py-2">
        <div class="d-flex justify-content-between small mb-1"><span>Persentase tagihan terbayar</span><strong>{{ $pct }}%</strong></div>
        <div class="progress" style="height:10px"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div>
        @if($overdueCount)<div class="small text-danger mt-1"><i class="bi bi-alarm"></i> {{ $overdueCount }} tagihan sudah lewat jatuh tempo.</div>@endif
    </div></div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-header">Pemasukan vs Pengeluaran per Bulan</div>
            <div class="card-body"><canvas id="chartMonthly" height="110"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Pemasukan per Jenis Biaya</div>
            <div class="card-body">
                @forelse($byFee as $name => $total)
                    <div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $name }}</span><span class="money">{{ rupiah($total) }}</span></div>
                @empty
                    <div class="text-muted small">Belum ada pemasukan.</div>
                @endforelse
            </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex">Pembayaran Terbaru <a href="{{ route('payments.index') }}" class="ms-auto small">Lihat semua</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Tanggal</th><th>Kwitansi</th><th>Pembayar</th><th class="money">Jumlah</th></tr></thead>
                <tbody>
                @forelse($recentPayments as $p)
                    <tr @class(['text-decoration-line-through text-muted' => $p->voided_at])>
                        <td>{{ tgl($p->payment_date) }}</td>
                        <td><a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                        <td>{{ $p->payer }}</td>
                        <td class="money">{{ rupiah($p->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center py-3">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex">Sisa Tagihan Terbesar <a href="{{ route('reports.outstanding') }}" class="ms-auto small">Laporan tunggakan</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Siswa</th><th>Kelas</th><th>Orang Tua</th><th class="money">Sisa</th></tr></thead>
                <tbody>
                @forelse($topOutstanding as $row)
                    <tr>
                        <td><a href="{{ route('students.show', $row->student_id) }}">{{ $row->student->name }}</a></td>
                        <td>{{ $row->student->gradeLevel?->code }}</td>
                        <td>{{ $row->student->guardian?->name ?? '-' }}</td>
                        <td class="money text-danger">{{ rupiah($row->sisa) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center py-3">Tidak ada tunggakan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Jumlah Siswa Aktif per Kelas</div>
    <div class="card-body d-flex flex-wrap gap-2">
        @forelse($studentsByGrade as $g)
            <a href="{{ route('students.index', ['grade' => $g->id]) }}" class="btn btn-sm btn-outline-brand">{{ $g->code }} <span class="badge text-bg-light">{{ $g->students_count }}</span></a>
        @empty
            <span class="text-muted small">Belum ada siswa.</span>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('chartMonthly'), {
    type: 'bar',
    data: {
        labels: @json(array_map(fn($m) => tgl($m.'-01', 'M Y'), $months)),
        datasets: [
            {label: 'Pemasukan', data: @json(array_values($income['totals'])), backgroundColor: '#2f7d4f'},
            {label: 'Pengeluaran', data: @json(array_values($expense['totals'])), backgroundColor: '#e0a030'},
        ]
    },
    options: {
        responsive: true,
        plugins: {tooltip: {callbacks: {label: c => c.dataset.label + ': ' + fmtRp(c.raw)}}},
        scales: {y: {ticks: {callback: v => fmtNum(v)}}}
    }
});
</script>
@endpush
