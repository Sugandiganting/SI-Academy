@extends('layouts.app')
@section('title', 'Terima Pembayaran')
@section('content')
<h1 class="page-title mb-3">Terima Pembayaran</h1>

<form method="post" action="{{ route('payments.store') }}" x-data="paymentForm(@js($mode), @js($fees), @js($student?->id), @js($guardian?->id), @js(route('lookup.open-items')), @js($bankTx?->amount_in))" x-init="init()">
    @csrf
    <input type="hidden" name="mode" :value="mode">
    @if($bankTx)
        <input type="hidden" name="bank_transaction_id" value="{{ $bankTx->id }}">
        <div class="alert alert-info small"><i class="bi bi-bank"></i> Mencatat pembayaran dari mutasi {{ $bankTx->bankAccount->name }} {{ tgl($bankTx->transaction_date) }}:
            <strong>{{ rupiah($bankTx->amount_in) }}</strong> — {{ $bankTx->description }}</div>
    @endif
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-body">
                <div class="btn-group btn-group-sm w-100 mb-3">
                    <button type="button" class="btn" :class="mode==='student' ? 'btn-brand' : 'btn-outline-secondary'" @click="setMode('student')">Per Siswa</button>
                    <button type="button" class="btn" :class="mode==='guardian' ? 'btn-brand' : 'btn-outline-secondary'" @click="setMode('guardian')">Per Orang Tua</button>
                    <button type="button" class="btn" :class="mode==='other' ? 'btn-brand' : 'btn-outline-secondary'" @click="setMode('other')">Non-Siswa</button>
                </div>
                <div x-show="mode==='student'" class="mb-3">
                    <label class="form-label required">Siswa</label>
                    <select name="student_id" id="studentSel" data-lookup="{{ route('lookup.students') }}?all=1" placeholder="Ketik nama siswa...">
                        @if($student)<option value="{{ $student->id }}" selected>{{ $student->name }} — {{ $student->gradeLevel?->code }}</option>@endif
                    </select>
                </div>
                <div x-show="mode==='guardian'" x-cloak class="mb-3">
                    <label class="form-label required">Orang Tua</label>
                    <select name="guardian_id" id="guardianSel" data-lookup="{{ route('lookup.guardians') }}" placeholder="Ketik nama orang tua / anak...">
                        @if($guardian)<option value="{{ $guardian->id }}" selected>{{ $guardian->name }}</option>@endif
                    </select>
                    <div class="form-text">Menampilkan tagihan semua anak dari orang tua ini, dibayar dalam satu kwitansi.</div>
                </div>
                <div x-show="mode==='other'" x-cloak class="mb-3">
                    <label class="form-label required">Nama Pembayar</label>
                    <input name="payer_name" class="form-control" value="{{ old('payer_name') }}" placeholder="mis. pengunjung Visitor Program">
                </div>
                <div class="mb-3"><label class="form-label required">Tanggal Bayar</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', $bankTx?->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required></div>
                <div class="mb-3"><label class="form-label required">Metode Pembayaran</label>
                    <select name="payment_method_id" class="form-select" required>
                        <option value="">- pilih -</option>
                        @foreach($methods as $m)<option value="{{ $m->id }}" @selected(old('payment_method_id', $bankTx?->bankAccount->paymentMethods->first()?->id) == $m->id)>{{ $m->name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">No. Referensi / Bukti Transfer</label>
                    <input name="reference" class="form-control" value="{{ old('reference', $bankTx ? \Illuminate\Support\Str::limit($bankTx->description, 250, '') : '') }}"></div>
                <div class="mb-3"><label class="form-label">No. Kwitansi</label>
                    <input name="receipt_no" class="form-control" value="{{ old('receipt_no') }}" placeholder="Kosongkan = otomatis">
                    <div class="form-text">Diisi otomatis sesuai format di Pengaturan.</div></div>
                <div class="mb-0"><label class="form-label">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="mis. Term II, Oktober & November">{{ old('notes') }}</textarea></div>
            </div></div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3" x-show="mode !== 'other'">
                <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                    <span>Tagihan Belum Lunas</span>
                    <div class="input-group input-group-sm ms-auto" style="max-width:330px">
                        <span class="input-group-text">Uang diterima</span>
                        <input class="form-control text-end money-input" x-model="received" placeholder="0">
                        <button type="button" class="btn btn-outline-brand" @click="autoAllocate()" title="Bagi otomatis ke tagihan terlama">Alokasikan</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Tagihan</th><th x-show="mode==='guardian'">Siswa</th><th>Item</th><th>Jatuh Tempo</th><th class="money">Sisa</th><th class="money" style="width:170px">Dibayar sekarang</th></tr></thead>
                        <tbody>
                        <template x-if="loading"><tr><td colspan="6" class="text-center text-muted py-3">Memuat...</td></tr></template>
                        <template x-if="!loading && !items.length"><tr><td colspan="6" class="text-center text-muted py-3" x-text="(studentId || guardianId) ? 'Tidak ada tagihan terbuka.' : 'Pilih siswa / orang tua terlebih dahulu.'"></td></tr></template>
                        <template x-for="(it, i) in items" :key="it.invoice_item_id">
                            <tr :class="parseNum(it.pay) > 0 ? 'table-success' : ''">
                                <td><span x-text="it.invoice_number"></span><div class="small text-muted" x-text="it.invoice_title"></div></td>
                                <td x-show="mode==='guardian'" x-text="it.student"></td>
                                <td><span x-text="it.fee_type"></span><div class="small text-muted" x-text="(it.description || '') + (it.service_date ? ' · ' + it.service_date : '')"></div></td>
                                <td :class="it.overdue ? 'text-danger fw-semibold' : ''" x-text="it.due_date || '-'"></td>
                                <td class="money" x-text="fmtNum(it.outstanding)"></td>
                                <td>
                                    <input type="hidden" :name="`lines[${i}][invoice_item_id]`" :value="it.invoice_item_id">
                                    <div class="input-group input-group-sm">
                                        <input class="form-control text-end money-input" :name="`lines[${i}][amount]`" :value="it.pay ? fmtNum(it.pay) : ''" @input="it.pay = parseNum($event.target.value)" placeholder="0">
                                        <button type="button" class="btn btn-outline-secondary" title="Lunasi" @click="it.pay = it.outstanding"><i class="bi bi-check2-all"></i></button>
                                    </div>
                                    <div class="small text-danger" x-show="parseNum(it.pay) > it.outstanding">Melebihi sisa</div>
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex align-items-center">Pembayaran Lain (tanpa tagihan)
                    <button type="button" class="btn btn-sm btn-outline-brand ms-auto" @click="extras.push({fee_type_id: '', description: '', amount: 0})"><i class="bi bi-plus"></i> Tambah</button>
                </div>
                <div class="card-body py-2">
                    <div class="small text-muted mb-2">Untuk pemasukan yang tidak ditagihkan sebelumnya, mis. Visitor Program, Tiket Performing Arts, atau penjualan lain. Isi angka negatif untuk refund.</div>
                    <template x-for="(x, i) in extras" :key="i">
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><select class="form-select form-select-sm" :name="`extra[${i}][fee_type_id]`" x-model="x.fee_type_id" required>
                                <option value="">- jenis biaya -</option>
                                <template x-for="f in fees" :key="f.id"><option :value="f.id" x-text="f.name"></option></template>
                            </select></div>
                            <div class="col-md-4"><input class="form-control form-control-sm" :name="`extra[${i}][description]`" x-model="x.description" placeholder="Keterangan"></div>
                            <div class="col-md-3"><input class="form-control form-control-sm text-end money-input" :name="`extra[${i}][amount]`" :value="x.amount ? fmtNum(x.amount) : ''" @input="x.amount = parseNum($event.target.value)" placeholder="0"></div>
                            <div class="col-md-1"><button type="button" class="btn btn-sm btn-link text-danger" @click="extras.splice(i,1)"><i class="bi bi-x-lg"></i></button></div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="card">
                <div class="card-body d-flex align-items-center flex-wrap gap-3">
                    <div class="fs-5">Total pembayaran: <strong class="text-brand" x-text="fmtRp(total())"></strong></div>
                    <div class="small text-warning" x-show="parseNum(received) > 0 && parseNum(received) !== total()">
                        Uang diterima <span x-text="fmtRp(parseNum(received))"></span>, selisih <span x-text="fmtRp(parseNum(received) - total())"></span></div>
                    <button class="btn btn-brand ms-auto" :disabled="total() === 0 || overpaid()"><i class="bi bi-save"></i> Simpan & Buat Kwitansi</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function paymentForm(mode, fees, studentId, guardianId, url, received) {
    return {
        mode, fees, studentId, guardianId, url, items: [], extras: [], loading: false, received: received ? fmtNum(received) : '',
        init() {
            const s = document.getElementById('studentSel'), g = document.getElementById('guardianSel');
            s.addEventListener('change', () => { this.studentId = s.value; this.load(); });
            g.addEventListener('change', () => { this.guardianId = g.value; this.load(); });
            this.load();
        },
        setMode(m) { this.mode = m; this.load(); },
        load() {
            this.items = [];
            let q = '';
            if (this.mode === 'student' && this.studentId) q = 'student_id=' + this.studentId;
            if (this.mode === 'guardian' && this.guardianId) q = 'guardian_id=' + this.guardianId;
            if (!q) return;
            this.loading = true;
            fetch(this.url + '?' + q).then(r => r.json()).then(rows => {
                this.items = rows.map(r => ({...r, pay: 0}));
                this.loading = false;
            });
        },
        autoAllocate() {
            let left = parseNum(this.received);
            this.items.forEach(it => { const take = Math.min(left, it.outstanding); it.pay = take > 0 ? take : 0; left -= it.pay; });
            if (left > 0) alert('Sisa ' + fmtRp(left) + ' tidak teralokasi (semua tagihan sudah terisi). Tambahkan sebagai "Pembayaran Lain" bila perlu.');
        },
        overpaid() { return this.items.some(it => parseNum(it.pay) > it.outstanding); },
        total() {
            return this.items.reduce((s, it) => s + parseNum(it.pay), 0) + this.extras.reduce((s, x) => s + parseNum(x.amount), 0);
        },
    };
}
</script>
@endpush
