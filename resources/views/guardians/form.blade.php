@extends('layouts.app')
@section('title', $guardian->exists ? 'Ubah Orang Tua' : 'Tambah Orang Tua')
@section('content')
<h1 class="page-title mb-3">{{ $guardian->exists ? 'Ubah Data Orang Tua / Wali' : 'Tambah Orang Tua / Wali' }}</h1>
<form method="post" action="{{ $guardian->exists ? route('guardians.update', $guardian) : route('guardians.store') }}" class="card" style="max-width:820px">
    @csrf @if($guardian->exists) @method('put') @endif
    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
    <div class="card-body row g-3">
        <div class="col-md-8"><label class="form-label required">Nama Orang Tua / Wali (penanggung tagihan)</label>
            <input name="name" class="form-control" value="{{ old('name', $guardian->name) }}" required></div>
        <div class="col-md-4"><label class="form-label">Hubungan</label>
            <select name="relation" class="form-select">
                <option value="">-</option>
                @foreach(['Ayah', 'Ibu', 'Ayah & Ibu', 'Wali'] as $r)<option @selected(old('relation', $guardian->relation) === $r)>{{ $r }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label">No. Telepon / WhatsApp</label>
            <input name="phone" class="form-control" value="{{ old('phone', $guardian->phone) }}" placeholder="08xxxxxxxxxx"></div>
        <div class="col-md-4"><label class="form-label">No. Telepon lain</label>
            <input name="phone2" class="form-control" value="{{ old('phone2', $guardian->phone2) }}"></div>
        <div class="col-md-4"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $guardian->email) }}"></div>
        <div class="col-md-6"><label class="form-label">Pekerjaan</label>
            <input name="occupation" class="form-control" value="{{ old('occupation', $guardian->occupation) }}"></div>
        <div class="col-md-12"><label class="form-label">Alamat</label>
            <textarea name="address" class="form-control" rows="2">{{ old('address', $guardian->address) }}</textarea></div>
        <div class="col-md-12"><label class="form-label">Catatan</label>
            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $guardian->notes) }}</textarea></div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan</button>
        <a href="{{ url()->previous() }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
