@extends('layouts.app')
@section('title', $invoice->exists ? 'Ubah Tagihan' : 'Buat Tagihan')
@section('content')
<h1 class="page-title mb-3">{{ $invoice->exists ? 'Ubah Tagihan '.$invoice->number : 'Buat Tagihan Siswa' }}</h1>

<form method="post" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}"
      x-data="invoiceForm(@js($items), @js($installments), @js($fees))">
    @csrf @if($invoice->exists) @method('put') @endif

    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-5">
            <label class="form-label required">Siswa</label>
            @if($invoice->exists)
                <input class="form-control" value="{{ $invoice->student->name }} ({{ $invoice->student->gradeLevel?->code }})" disabled>
            @else
                <select name="student_id" data-lookup="{{ route('lookup.students') }}" required placeholder="Ketik nama siswa...">
                    @if($student)<option value="{{ $student->id }}" selected>{{ $student->name }} — {{ $student->gradeLevel?->code }}</option>@endif
                </select>
            @endif
        </div>
        <div class="col-md-3">
            <label class="form-label">Tahun Ajaran</label>
            <select name="academic_year_id" class="form-select">
                <option value="">-</option>
                @foreach($years as $y)<option value="{{ $y->id }}" @selected(old('academic_year_id', $invoice->academic_year_id) == $y->id)>{{ $y->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Skema Pembayaran</label>
            <input name="payment_scheme" list="schemes" class="form-control" value="{{ old('payment_scheme', $invoice->payment_scheme) }}" placeholder="Per Tahun / Per Term / Per Bulan...">
            <datalist id="schemes">@foreach(\App\Models\Invoice::SCHEMES as $s)<option value="{{ $s }}">@endforeach</datalist>
        </div>
        <div class="col-md-6">
            <label class="form-label required">Judul Tagihan</label>
            <input name="title" class="form-control" value="{{ old('title', $invoice->title) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label required">Tanggal Tagihan</label>
            <input type="date" name="issue_date" class="form-control" value="{{ old('issue_date', $invoice->issue_date?->format('Y-m-d')) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Jatuh Tempo</label>
            <input type="date" name="due_date" class="form-control" value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}">
        </div>
        <div class="col-12">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" class="form-control" placeholder="mis. diskon 25% + 10% saudara kandung">{{ old('notes', $invoice->notes) }}</textarea>
        </div>
    </div></div>

    <div class="card mb-3">
        <div class="card-header d-flex align-items-center">Rincian Biaya
            <button type="button" class="btn btn-sm btn-outline-brand ms-auto" @click="addItem()"><i class="bi bi-plus"></i> Tambah baris</button>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr>
                <th style="min-width:180px">Jenis Biaya</th><th style="min-width:160px">Keterangan</th>
                <th style="width:80px">Qty</th><th style="width:140px" class="money">Harga</th>
                <th style="width:90px">Disc %</th><th style="min-width:130px">Ket. Diskon</th>
                <th class="money" style="width:130px">Diskon</th><th class="money" style="width:140px">Subtotal</th><th></th>
            </tr></thead>
            <tbody>
            <template x-for="(it, i) in items" :key="i">
                <tr>
                    <td>
                        <input type="hidden" :name="`items[${i}][id]`" :value="it.id ?? ''">
                        <select class="form-select form-select-sm" :name="`items[${i}][fee_type_id]`" x-model="it.fee_type_id" @change="feeChanged(it)" required>
                            <option value="">- pilih -</option>
                            <template x-for="f in fees" :key="f.id"><option :value="f.id" x-text="f.name" :selected="f.id == it.fee_type_id"></option></template>
                        </select>
                    </td>
                    <td><input class="form-control form-control-sm" :name="`items[${i}][description]`" x-model="it.description" placeholder="mis. Term I"></td>
                    <td><input type="number" step="0.01" min="0.01" class="form-control form-control-sm" :name="`items[${i}][quantity]`" x-model="it.quantity"></td>
                    <td><input class="form-control form-control-sm text-end money-input" inputmode="numeric" :name="`items[${i}][unit_price]`" :value="fmtNum(it.unit_price)" @input="it.unit_price = parseNum($event.target.value)"></td>
                    <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" :name="`items[${i}][discount_percent]`" x-model="it.discount_percent"></td>
                    <td><input class="form-control form-control-sm" :name="`items[${i}][discount_note]`" x-model="it.discount_note" placeholder="25% + 10%"></td>
                    <td class="money text-danger" x-text="fmtNum(discount(it))"></td>
                    <td class="money fw-semibold" x-text="fmtNum(net(it))"></td>
                    <td><button type="button" class="btn btn-sm btn-link text-danger" @click="items.splice(i,1)" :disabled="items.length === 1 || it.paid > 0" title="Hapus"><i class="bi bi-x-lg"></i></button></td>
                </tr>
            </template>
            </tbody>
            <tfoot>
                <tr><th colspan="6" class="text-end">Total sebelum diskon</th><th></th><th class="money" x-text="fmtNum(items.reduce((s, it) => s + gross(it), 0))"></th><th></th></tr>
                <tr><th colspan="6" class="text-end">Total diskon</th><th></th><th class="money text-danger" x-text="fmtNum(items.reduce((s, it) => s + discount(it), 0))"></th><th></th></tr>
                <tr class="table-light"><th colspan="6" class="text-end fs-6">TOTAL TAGIHAN</th><th></th><th class="money fs-6" x-text="fmtRp(total())"></th><th></th></tr>
            </tfoot>
        </table></div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" name="use_installments" value="1" id="useInst" x-model="useInst">
                <label class="form-check-label" for="useInst">Pembayaran dicicil (jumlah cicilan bebas ditentukan)</label>
            </div>
        </div>
        <div class="card-body" x-show="useInst" x-cloak>
            <div class="row g-2 align-items-end mb-3">
                <div class="col-auto"><label class="form-label">Jumlah cicilan</label><input type="number" min="1" max="60" class="form-control form-control-sm" x-model.number="gen.count" style="width:90px"></div>
                <div class="col-auto"><label class="form-label">Jatuh tempo pertama</label><input type="date" class="form-control form-control-sm" x-model="gen.first"></div>
                <div class="col-auto"><label class="form-label">Jarak</label>
                    <select class="form-select form-select-sm" x-model.number="gen.interval">
                        <option value="1">Tiap bulan</option><option value="2">Tiap 2 bulan</option><option value="3">Tiap 3 bulan (term)</option>
                        <option value="4">Tiap 4 bulan</option><option value="6">Tiap 6 bulan (semester)</option>
                    </select></div>
                <div class="col-auto"><label class="form-label">Label</label>
                    <select class="form-select form-select-sm" x-model="gen.prefix"><option>Cicilan</option><option>Term</option><option>Bulan</option></select></div>
                <div class="col-auto"><button type="button" class="btn btn-sm btn-outline-brand" @click="generate()"><i class="bi bi-magic"></i> Buat jadwal</button></div>
                <div class="col-auto"><button type="button" class="btn btn-sm btn-outline-secondary" @click="installments.push({label: 'Cicilan ' + (installments.length + 1), due_date: '', amount: 0})"><i class="bi bi-plus"></i> Baris</button></div>
            </div>
            <table class="table table-sm" style="max-width:640px">
                <thead><tr><th>#</th><th>Label</th><th>Jatuh Tempo</th><th class="money">Jumlah</th><th></th></tr></thead>
                <tbody>
                <template x-for="(ins, i) in installments" :key="i">
                    <tr>
                        <td x-text="i + 1"></td>
                        <td><input class="form-control form-control-sm" :name="`installments[${i}][label]`" x-model="ins.label"></td>
                        <td><input type="date" class="form-control form-control-sm" :name="`installments[${i}][due_date]`" x-model="ins.due_date"></td>
                        <td><input class="form-control form-control-sm text-end money-input" :name="`installments[${i}][amount]`" :value="fmtNum(ins.amount)" @input="ins.amount = parseNum($event.target.value)"></td>
                        <td><button type="button" class="btn btn-sm btn-link text-danger" @click="installments.splice(i,1)"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                </template>
                </tbody>
                <tfoot><tr><th colspan="3" class="text-end">Jumlah cicilan</th>
                    <th class="money" :class="instTotal() === total() ? 'text-success' : 'text-danger'" x-text="fmtNum(instTotal())"></th><th></th></tr></tfoot>
            </table>
            <div class="small text-danger" x-show="installments.length && instTotal() !== total()">Jumlah cicilan harus sama dengan total tagihan (selisih <span x-text="fmtRp(total() - instTotal())"></span>).</div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan Tagihan</button>
        <a href="{{ $invoice->exists ? route('invoices.show', $invoice) : route('invoices.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
function invoiceForm(items, installments, fees) {
    return {
        items: items.map(i => ({...i, unit_price: parseNum(i.unit_price), quantity: i.quantity || 1, discount_percent: i.discount_percent || 0})),
        installments: installments.map(i => ({...i, amount: parseNum(i.amount)})),
        fees,
        useInst: installments.length > 0,
        gen: {count: 4, first: new Date().toISOString().slice(0, 10), interval: 3, prefix: 'Term'},
        gross(it) { return Math.round((parseFloat(it.quantity) || 0) * parseNum(it.unit_price)); },
        discount(it) { return Math.round(this.gross(it) * (parseFloat(it.discount_percent) || 0) / 100); },
        net(it) { return this.gross(it) - this.discount(it); },
        total() { return this.items.reduce((s, it) => s + this.net(it), 0); },
        instTotal() { return this.installments.reduce((s, i) => s + parseNum(i.amount), 0); },
        addItem() { this.items.push({fee_type_id: '', description: '', quantity: 1, unit_price: 0, discount_percent: 0, discount_note: '', paid: 0}); },
        feeChanged(it) {
            const f = this.fees.find(f => f.id == it.fee_type_id);
            if (f && !parseNum(it.unit_price) && f.default_amount) it.unit_price = f.default_amount;
        },
        generate() {
            const n = Math.max(1, parseInt(this.gen.count) || 1), total = this.total(), base = Math.floor(total / n);
            const romans = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
            this.installments = [];
            for (let i = 0; i < n; i++) {
                let due = '';
                if (this.gen.first) {
                    const d = new Date(this.gen.first + 'T00:00:00');
                    d.setMonth(d.getMonth() + i * this.gen.interval);
                    due = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                }
                const label = this.gen.prefix === 'Term' ? 'Term ' + (romans[i] || i + 1) : this.gen.prefix + ' ' + (i + 1);
                this.installments.push({label, due_date: due, amount: i === n - 1 ? total - base * (n - 1) : base});
            }
        },
    };
}
</script>
@endpush
