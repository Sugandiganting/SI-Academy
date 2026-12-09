@extends('layouts.app')
@section('title', $student->exists ? 'Ubah Siswa' : 'Tambah Siswa')
@section('content')
<h1 class="page-title mb-3">{{ $student->exists ? 'Ubah Data Siswa' : 'Tambah Siswa' }}</h1>
<form method="post" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}"
      x-data="{ status: @js(old('status', $student->status)), mode: @js(old('guardian_mode', 'existing')) }">
    @csrf @if($student->exists) @method('put') @endif
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3"><div class="card-header">Identitas Siswa</div><div class="card-body row g-3">
                <div class="col-md-4"><label class="form-label">NIS</label>
                    <input name="nis" class="form-control" value="{{ old('nis', $student->nis) }}"></div>
                <div class="col-md-8"><label class="form-label">NIK</label>
                    <input name="nik" class="form-control" value="{{ old('nik', $student->nik) }}" inputmode="numeric"></div>
                <div class="col-md-12"><label class="form-label required">Nama Lengkap</label>
                    <input name="name" class="form-control" value="{{ old('name', $student->name) }}" required></div>
                <div class="col-md-4"><label class="form-label">Nama Panggilan</label>
                    <input name="nickname" class="form-control" value="{{ old('nickname', $student->nickname) }}"></div>
                <div class="col-md-3"><label class="form-label">Jenis Kelamin</label>
                    <select name="gender" class="form-select">
                        <option value="">-</option>
                        <option value="L" @selected(old('gender', $student->gender) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender', $student->gender) === 'P')>Perempuan</option>
                    </select></div>
                <div class="col-md-5"><label class="form-label">Kelas</label>
                    <select name="grade_level_id" class="form-select">
                        <option value="">-</option>
                        @foreach($grades as $g)<option value="{{ $g->id }}" @selected(old('grade_level_id', $student->grade_level_id) == $g->id)>{{ $g->code }} - {{ $g->name }}</option>@endforeach
                    </select></div>
                <div class="col-md-6"><label class="form-label">Tempat Lahir</label>
                    <input name="birth_place" class="form-control" value="{{ old('birth_place', $student->birth_place) }}"></div>
                <div class="col-md-6" x-data="{ d: @js(old('birth_date', $student->birth_date?->format('Y-m-d'))) }">
                    <label class="form-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="form-control" x-model="d">
                    <div class="form-text" x-show="d" x-text="(() => { if(!d) return ''; const b = new Date(d), n = new Date(); let y = n.getFullYear()-b.getFullYear(), m = n.getMonth()-b.getMonth(); if (n.getDate() < b.getDate()) m--; if (m < 0) { y--; m += 12; } return 'Umur: ' + y + ' tahun ' + m + ' bulan'; })()"></div>
                </div>
                <div class="col-md-4"><label class="form-label">Kewarganegaraan</label>
                    <input name="nationality" class="form-control" value="{{ old('nationality', $student->nationality) }}" list="dl-nationality"></div>
                <div class="col-md-4"><label class="form-label">Agama</label>
                    <input name="religion" class="form-control" value="{{ old('religion', $student->religion) }}" list="dl-religion"></div>
                <div class="col-md-2"><label class="form-label">Anak ke-</label>
                    <input type="number" min="1" name="child_number" class="form-control" value="{{ old('child_number', $student->child_number) }}"></div>
                <div class="col-md-2"><label class="form-label">Jml Saudara</label>
                    <input type="number" min="0" name="siblings_count" class="form-control" value="{{ old('siblings_count', $student->siblings_count) }}"></div>
                <div class="col-md-6"><label class="form-label">Tanggal Masuk</label>
                    <input type="date" name="enrolled_at" class="form-control" value="{{ old('enrolled_at', $student->enrolled_at?->format('Y-m-d')) }}"></div>
                <div class="col-12"><label class="form-label">Alamat</label>
                    <textarea name="address" rows="2" class="form-control">{{ old('address', $student->address) }}</textarea></div>
                <div class="col-12"><label class="form-label">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes', $student->notes) }}</textarea></div>
            </div></div>
            <div class="card mb-3"><div class="card-header">Kesehatan & Kontak Darurat</div><div class="card-body row g-3">
                <div class="col-12"><label class="form-label">Alergi / Catatan Kesehatan</label>
                    <textarea name="allergies" rows="2" class="form-control" placeholder="mis. alergi kacang, vegetarian">{{ old('allergies', $student->allergies) }}</textarea></div>
                <div class="col-md-4"><label class="form-label">Tinggi (cm)</label>
                    <input type="number" step="0.1" min="0" name="height_cm" class="form-control" value="{{ old('height_cm', $student->height_cm) }}"></div>
                <div class="col-md-4"><label class="form-label">Berat (kg)</label>
                    <input type="number" step="0.01" min="0" name="weight_kg" class="form-control" value="{{ old('weight_kg', $student->weight_kg) }}"></div>
                <div class="col-md-4"><label class="form-label">Lingkar Kepala (cm)</label>
                    <input type="number" step="0.1" min="0" name="head_circumference_cm" class="form-control" value="{{ old('head_circumference_cm', $student->head_circumference_cm) }}"></div>
                <div class="col-md-8"><label class="form-label">Kontak Darurat (nama / no. telepon)</label>
                    <input name="emergency_contact" class="form-control" value="{{ old('emergency_contact', $student->emergency_contact) }}"></div>
                <div class="col-md-4"><label class="form-label">Hubungan</label>
                    <input name="emergency_relation" class="form-control" value="{{ old('emergency_relation', $student->emergency_relation) }}" placeholder="mis. Nenek, Paman"></div>
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3"><div class="card-header">Orang Tua / Penanggung Tagihan</div><div class="card-body">
                <div class="btn-group btn-group-sm mb-3">
                    <input type="radio" class="btn-check" name="guardian_mode" value="existing" id="gm1" x-model="mode">
                    <label class="btn btn-outline-secondary" for="gm1">Pilih yang sudah ada</label>
                    <input type="radio" class="btn-check" name="guardian_mode" value="new" id="gm2" x-model="mode">
                    <label class="btn btn-outline-secondary" for="gm2">Buat baru</label>
                </div>
                <div x-show="mode === 'existing'">
                    <select name="guardian_id" data-lookup="{{ route('lookup.guardians') }}" placeholder="Ketik nama orang tua / nama anak...">
                        @if($guardian)<option value="{{ $guardian->id }}" selected>{{ $guardian->name }}</option>@endif
                    </select>
                    <div class="form-text">Saudara kandung cukup memakai orang tua yang sama, sehingga tagihan bisa digabung.</div>
                </div>
                <div x-show="mode === 'new'" x-cloak class="row g-2">
                    @foreach(['father' => 'Ayah', 'mother' => 'Ibu'] as $p => $label)
                        <div class="col-12 fw-semibold small mt-2">{{ $label }}</div>
                        <div class="col-12"><input name="new_{{ $p }}_name" class="form-control form-control-sm" placeholder="Nama {{ $label }}" value="{{ old('new_'.$p.'_name') }}"></div>
                        <div class="col-6"><input name="new_{{ $p }}_phone" class="form-control form-control-sm" placeholder="No. HP / WA {{ $label }}" value="{{ old('new_'.$p.'_phone') }}"></div>
                        <div class="col-6"><input type="email" name="new_{{ $p }}_email" class="form-control form-control-sm" placeholder="Email {{ $label }}" value="{{ old('new_'.$p.'_email') }}"></div>
                    @endforeach
                    <div class="col-12 form-text">Data lengkap (pekerjaan, NIK, pendidikan) bisa dilengkapi di menu Orang Tua / Wali.</div>
                </div>
            </div></div>
            <div class="card mb-3"><div class="card-header">Status Siswa</div><div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label required">Status</label>
                    <select name="status" class="form-select" x-model="status">
                        @foreach(\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select></div>
                <div class="col-md-6" x-show="status !== 'aktif'"><label class="form-label required">Tanggal <span x-text="status"></span></label>
                    <input type="date" name="status_date" class="form-control" value="{{ old('status_date', $student->status_date?->format('Y-m-d')) }}"></div>
                <div class="col-12" x-show="status !== 'aktif'"><label class="form-label">Keterangan (mis. pindah ke sekolah X)</label>
                    <input name="status_note" class="form-control" value="{{ old('status_note', $student->status_note) }}"></div>
            </div></div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan</button>
        <a href="{{ $student->exists ? route('students.show', $student) : route('students.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
<datalist id="dl-religion">@foreach(\App\Models\Student::RELIGIONS as $r)<option value="{{ $r }}">@endforeach</datalist>
<datalist id="dl-nationality"><option value="Indonesia"><option value="Australia"><option value="Jepang"><option value="Amerika Serikat"><option value="Rusia"><option value="Italia"></datalist>
@endsection
