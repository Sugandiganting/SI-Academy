@extends('layouts.app')
@section('title', 'Tagihan Massal')
@section('content')
<h1 class="page-title mb-1">Tagihan Massal</h1>
<p class="text-muted small mb-3">Untuk biaya yang ditagihkan ke banyak siswa sekaligus, mis. <strong>catering harian</strong>, ekskul, excursion, atau seragam.
    Centang siswa yang ikut, nominal bisa diubah per siswa. Dengan mode <em>"gabungkan"</em>, catering harian otomatis terkumpul di satu tagihan bulanan per siswa.</p>

<form method="post" action="{{ route('invoices.bulk.store') }}" x-data="bulkForm(@js($students), @js($fees))">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label required">Jenis Biaya</label>
            <select name="fee_type_id" class="form-select" x-model="feeId" @change="onFee()" required>
                <option value="">- pilih -</option>
                @foreach($fees as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label">Tanggal Layanan</label>
            <input type="date" name="service_date" class="form-control" x-model="serviceDate" @change="autoTitle()"></div>
        <div class="col-md-4"><label class="form-label required">Judul Tagihan</label>
            <input name="title" class="form-control" x-model="title" @input="titleTouched = true" required>
            <div class="form-text">Tagihan dengan judul sama akan digabung (mode gabung).</div></div>
        <div class="col-md-3"><label class="form-label">Keterangan item</label>
            <input name="description" class="form-control" x-model="description" placeholder="mis. Makan siang"></div>
        <div class="col-md-2"><label class="form-label required">Tanggal Tagihan</label>
            <input type="date" name="issue_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
        <div class="col-md-2"><label class="form-label">Jatuh Tempo</label>
            <input type="date" name="due_date" class="form-control"></div>
        <div class="col-md-2"><label class="form-label">Tahun Ajaran</label>
            <select name="academic_year_id" class="form-select">
                @foreach($years as $y)<option value="{{ $y->id }}" @selected($activeYear?->id === $y->id)>{{ $y->name }}</option>@endforeach
            </select></div>
        <div class="col-md-3"><label class="form-label">Nominal per siswa (bawaan)</label>
            <div class="input-group"><input class="form-control text-end money-input" :value="fmtNum(defaultPrice)" @input="defaultPrice = parseNum($event.target.value)">
                <button type="button" class="btn btn-outline-secondary" @click="applyPrice()" title="Terapkan ke yang dicentang">Terapkan</button></div></div>
        <div class="col-md-3"><label class="form-label">Mode</label>
            <select name="mode" class="form-select">
                <option value="append">Gabungkan ke tagihan dengan judul sama</option>
                <option value="new">Selalu buat tagihan baru</option>
            </select></div>
    </div></div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <span>Pilih Siswa</span>
            <select class="form-select form-select-sm" style="width:auto" x-model="gradeFilter">
                <option value="">Semua kelas</option>
                @foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->code }} - {{ $g->name }}</option>@endforeach
            </select>
            <div class="input-group input-group-sm" style="width:240px">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control" placeholder="Cari nama siswa..." x-model="search" @keydown.enter.prevent>
                <button type="button" class="btn btn-outline-secondary" x-show="search" @click="search = ''" title="Hapus pencarian"><i class="bi bi-x-lg"></i></button>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="setVisible(true)">Centang yang tampil</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="setVisible(false)">Hapus centang</button>
            <span class="ms-auto small">Terpilih: <strong x-text="selected().length"></strong> siswa · Total: <strong x-text="fmtRp(total())"></strong></span>
        </div>
        <div class="table-responsive" style="max-height:60vh">
            <table class="table table-sm table-hover mb-0">
                <thead class="sticky-top"><tr><th style="width:40px"></th><th>Nama</th><th>Kelas</th><th style="width:90px">Qty</th><th style="width:150px" class="money">Harga</th><th style="width:90px">Disc %</th><th class="money" style="width:140px">Subtotal</th></tr></thead>
                <tbody>
                <template x-for="(s, i) in rows" :key="s.id">
                    <tr x-show="visible(s)" :class="s.selected ? 'table-success' : ''">
                        <td>
                            <input type="hidden" :name="`rows[${i}][student_id]`" :value="s.id" :disabled="!s.selected">
                            <input type="checkbox" class="form-check-input" :name="`rows[${i}][selected]`" value="1" x-model="s.selected" @change="fill(s)">
                        </td>
                        <td @click="s.selected = !s.selected; fill(s)" class="cursor-pointer"><span x-text="s.name"></span> <small class="text-muted" x-text="s.nickname ? '(' + s.nickname + ')' : ''"></small></td>
                        <td x-text="s.grade"></td>
                        <td><input type="number" min="0.01" step="0.01" class="form-control form-control-sm" :name="`rows[${i}][quantity]`" x-model="s.quantity" :disabled="!s.selected"></td>
                        <td><input class="form-control form-control-sm text-end money-input" :name="`rows[${i}][unit_price]`" :value="fmtNum(s.unit_price)" @input="s.unit_price = parseNum($event.target.value)" :disabled="!s.selected"></td>
                        <td><input type="number" min="0" max="100" step="0.01" class="form-control form-control-sm" :name="`rows[${i}][discount_percent]`" x-model="s.discount_percent" :disabled="!s.selected"></td>
                        <td class="money" x-text="s.selected ? fmtNum(sub(s)) : '-'"></td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>
    </div>
    <div class="sticky-actions d-flex gap-2 rounded">
        <button class="btn btn-brand" :disabled="!selected().length"><i class="bi bi-save"></i> Simpan Tagihan (<span x-text="selected().length"></span> siswa)</button>
        <a href="{{ route('invoices.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
function bulkForm(students, fees) {
    return {
        rows: students.map(s => ({...s, selected: false, quantity: 1, unit_price: 0, discount_percent: 0})),
        fees, feeId: '', title: '', titleTouched: false, description: '', defaultPrice: 0,
        serviceDate: new Date().toISOString().slice(0, 10), gradeFilter: '', search: '',
        visible(s) {
            return (!this.gradeFilter || s.grade_id == this.gradeFilter)
                && (!this.search || (s.name + ' ' + (s.nickname || '')).toLowerCase().includes(this.search.toLowerCase()));
        },
        setVisible(v) { this.rows.forEach(s => { if (this.visible(s)) { s.selected = v; if (v && !s.unit_price) s.unit_price = this.defaultPrice; } }); },
        applyPrice() { this.rows.forEach(s => { if (s.selected) s.unit_price = this.defaultPrice; }); },
        selected() { return this.rows.filter(s => s.selected); },
        sub(s) { const g = Math.round((parseFloat(s.quantity) || 0) * parseNum(s.unit_price)); return g - Math.round(g * (parseFloat(s.discount_percent) || 0) / 100); },
        total() { return this.selected().reduce((t, s) => t + this.sub(s), 0); },
        onFee() {
            const f = this.fees.find(f => f.id == this.feeId);
            if (f && f.default_amount) { this.defaultPrice = f.default_amount; }
            this.autoTitle();
        },
        autoTitle() {
            if (this.titleTouched) return;
            const f = this.fees.find(f => f.id == this.feeId);
            if (!f) return;
            const d = this.serviceDate ? new Date(this.serviceDate + 'T00:00:00') : new Date();
            const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            this.title = f.name + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
        },
        // Saat dicentang dan harga masih 0, isi dengan nominal bawaan
        fill(s) { if (s.selected && !s.unit_price) s.unit_price = this.defaultPrice; },
    };
}
</script>
@endpush
