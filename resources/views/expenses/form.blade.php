@extends('layouts.app')
@section('title', $expense->exists ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')
@section('content')
<h1 class="page-title mb-3">{{ $expense->exists ? 'Ubah Pengeluaran '.$expense->number : 'Catat Pengeluaran' }}</h1>
<form method="post" enctype="multipart/form-data" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" class="card" style="max-width:760px">
    @csrf @if($expense->exists) @method('put') @endif
    <div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label required">Tanggal</label>
            <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" required></div>
        <div class="col-md-8"><label class="form-label required">Kategori</label>
            <select name="expense_category_id" class="form-select" required>
                <option value="">- pilih -</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="col-md-8"><label class="form-label required">Keterangan</label>
            <input name="description" class="form-control" value="{{ old('description', $expense->description) }}" required></div>
        <div class="col-md-4"><label class="form-label required">Jumlah (Rp)</label>
            <input name="amount" class="form-control text-end money-input" inputmode="numeric" value="{{ old('amount', $expense->amount ? number_format($expense->amount, 0, ',', '.') : '') }}" required></div>
        <div class="col-md-6"><label class="form-label">Dibayar kepada</label>
            <input name="payee" class="form-control" value="{{ old('payee', $expense->payee) }}"></div>
        <div class="col-md-6"><label class="form-label">Dibayar dari / metode</label>
            <select name="payment_method_id" class="form-select">
                <option value="">-</option>
                @foreach($methods as $m)<option value="{{ $m->id }}" @selected(old('payment_method_id', $expense->payment_method_id) == $m->id)>{{ $m->name }}</option>@endforeach
            </select></div>
        <div class="col-md-6"><label class="form-label">No. Referensi / Nota</label>
            <input name="reference" class="form-control" value="{{ old('reference', $expense->reference) }}"></div>
        <div class="col-md-6"><label class="form-label">Lampiran (foto nota / PDF)</label>
            <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
            @if($expense->attachment_path)<div class="form-text"><a href="{{ route('expenses.attachment', $expense) }}" target="_blank">Lihat lampiran saat ini</a></div>@endif</div>
        <div class="col-12"><label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $expense->notes) }}</textarea></div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan</button>
        <a href="{{ route('expenses.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
