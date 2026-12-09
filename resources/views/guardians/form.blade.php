@extends('layouts.app')
@section('title', $guardian->exists ? 'Ubah Orang Tua' : 'Tambah Orang Tua')
@section('content')
<h1 class="page-title mb-3">{{ $guardian->exists ? 'Ubah Data Orang Tua / Wali' : 'Tambah Orang Tua / Wali' }}</h1>
<form method="post" action="{{ $guardian->exists ? route('guardians.update', $guardian) : route('guardians.store') }}"
      x-data="{ name: @js(old('name', $guardian->name)), touched: @js((bool) $guardian->exists),
               f: @js(old('father_name', $guardian->father_name)), m: @js(old('mother_name', $guardian->mother_name)),
               auto() { if (!this.touched) this.name = [this.f, this.m].filter(Boolean).join(' & '); } }">
    @csrf @if($guardian->exists) @method('put') @endif
    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
    <div class="row g-3">
        @foreach(['father' => 'Ayah', 'mother' => 'Ibu'] as $p => $label)
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-header"><i class="bi bi-person"></i> Data {{ $label }}</div><div class="card-body row g-3">
                <div class="col-12"><label class="form-label">Nama {{ $label }}</label>
                    <input name="{{ $p }}_name" class="form-control" value="{{ old($p.'_name', $guardian->{$p.'_name'}) }}"
                           x-model="{{ $p === 'father' ? 'f' : 'm' }}" @input="auto()"></div>
                <div class="col-md-6"><label class="form-label">No. HP / WA</label>
                    <input name="{{ $p }}_phone" class="form-control" value="{{ old($p.'_phone', $guardian->{$p.'_phone'}) }}" placeholder="08xxxxxxxxxx"></div>
                <div class="col-md-6"><label class="form-label">Email</label>
                    <input type="email" name="{{ $p }}_email" class="form-control" value="{{ old($p.'_email', $guardian->{$p.'_email'}) }}"></div>
                <div class="col-md-6"><label class="form-label">Pekerjaan</label>
                    <input name="{{ $p }}_occupation" class="form-control" value="{{ old($p.'_occupation', $guardian->{$p.'_occupation'}) }}"></div>
                <div class="col-md-6"><label class="form-label">NIK / No. Paspor</label>
                    <input name="{{ $p }}_nik" class="form-control" value="{{ old($p.'_nik', $guardian->{$p.'_nik'}) }}"></div>
                <div class="col-md-6"><label class="form-label">Pendidikan Terakhir</label>
                    <input name="{{ $p }}_education" class="form-control" value="{{ old($p.'_education', $guardian->{$p.'_education'}) }}" list="dl-education"></div>
                <div class="col-md-6"><label class="form-label">Tahun Lahir</label>
                    <input type="number" min="1900" max="{{ now()->year }}" name="{{ $p }}_birth_year" class="form-control" value="{{ old($p.'_birth_year', $guardian->{$p.'_birth_year'}) }}"></div>
            </div></div>
        </div>
        @endforeach
        <div class="col-12">
            <div class="card"><div class="card-header"><i class="bi bi-receipt"></i> Kontak Penagihan <span class="small text-muted fw-normal">— tagihan, kwitansi & pengingat dikirim ke kontak ini (email juga ditembuskan ke ayah & ibu)</span></div>
            <div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label required">Nama yang ditampilkan</label>
                    <input name="name" class="form-control" x-model="name" @input="touched = true" required></div>
                <div class="col-md-2"><label class="form-label">Hubungan</label>
                    <select name="relation" class="form-select">
                        <option value="">-</option>
                        @foreach(['Ayah', 'Ibu', 'Ayah & Ibu', 'Wali'] as $r)<option @selected(old('relation', $guardian->relation) === $r)>{{ $r }}</option>@endforeach
                    </select></div>
                <div class="col-md-4"><label class="form-label">Email Tagihan</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $guardian->email) }}"></div>
                <div class="col-md-4"><label class="form-label">No. WA Tagihan</label>
                    <input name="phone" class="form-control" value="{{ old('phone', $guardian->phone) }}" placeholder="08xxxxxxxxxx"></div>
                <div class="col-md-4"><label class="form-label">No. Telepon lain</label>
                    <input name="phone2" class="form-control" value="{{ old('phone2', $guardian->phone2) }}"></div>
                <div class="col-md-12"><label class="form-label">Alamat Rumah</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address', $guardian->address) }}</textarea></div>
                <div class="col-md-12"><label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $guardian->notes) }}</textarea></div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan</button>
                <a href="{{ url()->previous() }}" class="btn btn-light">Batal</a>
            </div></div>
        </div>
    </div>
</form>
<datalist id="dl-education">@foreach(\App\Models\Guardian::EDUCATIONS as $e)<option value="{{ $e }}">@endforeach</datalist>
@endsection
