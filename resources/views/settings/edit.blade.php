@extends('layouts.app')
@section('title', 'Pengaturan Sistem')
@section('content')
<h1 class="page-title mb-3">Pengaturan Sistem</h1>
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('put')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header">Identitas Sekolah</div><div class="card-body row g-3">
                <div class="col-12"><label class="form-label required">Nama Sekolah</label><input name="school_name" class="form-control" value="{{ $values['school_name'] }}" required></div>
                <div class="col-12"><label class="form-label">Alamat</label><textarea name="school_address" rows="2" class="form-control">{{ $values['school_address'] }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Telepon</label><input name="school_phone" class="form-control" value="{{ $values['school_phone'] }}"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input name="school_email" class="form-control" value="{{ $values['school_email'] }}"></div>
                <div class="col-12"><label class="form-label">Logo</label>
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ school_logo() }}" alt="Logo" style="height:64px">
                        <input type="file" name="logo" class="form-control" accept="image/*">
                    </div>
                    <div class="form-text">{{ $values['school_logo'] ? 'Memakai logo yang diunggah.' : 'Memakai logo bawaan Trihita Alam Eco School.' }} Unggah gambar lain hanya bila ingin mengganti.</div>
                    @if($values['school_logo'])<div class="form-check mt-1"><input type="checkbox" class="form-check-input" name="remove_logo" value="1" id="rl"><label for="rl" class="form-check-label small">Hapus logo unggahan (kembali ke logo bawaan)</label></div>@endif
                </div>
            </div></div>

            <div class="card mb-3"><div class="card-header">Kwitansi</div><div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label">Penanda tangan (jabatan)</label><input name="receipt_signer" class="form-control" value="{{ $values['receipt_signer'] }}"></div>
                <div class="col-12"><label class="form-label">Catatan kaki kwitansi</label><input name="receipt_footer" class="form-control" value="{{ $values['receipt_footer'] }}"></div>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header">Format Penomoran Otomatis</div><div class="card-body">
                <p class="small text-muted mb-2">Kode yang bisa dipakai:
                    <code>{YYYY}</code> tahun, <code>{YY}</code> tahun 2 digit, <code>{MM}</code> bulan, <code>{DD}</code> tanggal,
                    <code>{ROM}</code> bulan romawi, <code>{TA}</code> tahun ajaran, <code>{SEQ:4}</code> nomor urut 4 digit.
                    Contoh: <code>KW/{YYYY}/{MM}/{SEQ:4}</code> → KW/2026/12/0001, atau <code>R-{SEQ:5}</code> → R-00001.</p>
                @foreach(['receipt' => 'Kwitansi Pembayaran', 'invoice' => 'Tagihan', 'expense' => 'Pengeluaran'] as $t => $label)
                    <div class="row g-2 mb-2 align-items-end">
                        <div class="col-md-6"><label class="form-label">{{ $label }}</label><input name="{{ $t }}_format" class="form-control" value="{{ $values[$t.'_format'] }}"></div>
                        <div class="col-md-3"><label class="form-label">Nomor urut direset</label>
                            <select name="{{ $t }}_reset" class="form-select">
                                @foreach(['yearly' => 'Tiap tahun', 'monthly' => 'Tiap bulan', 'never' => 'Tidak pernah'] as $k => $v)<option value="{{ $k }}" @selected($values[$t.'_reset'] === $k)>{{ $v }}</option>@endforeach
                            </select></div>
                        <div class="col-md-3 small text-muted">Contoh:<br><strong>{{ $preview[$t] }}</strong></div>
                    </div>
                @endforeach
            </div></div>

            <div class="card mb-3" id="email"><div class="card-header">Email (SMTP) untuk pengiriman tagihan & kwitansi</div><div class="card-body row g-3">
                <div class="col-12 form-check form-switch ms-2"><input type="checkbox" class="form-check-input" name="mail_enabled" value="1" id="me" @checked($values['mail_enabled'] === '1')>
                    <label for="me" class="form-check-label">Aktifkan pengiriman email</label></div>
                <div class="col-md-8"><label class="form-label">SMTP Host</label><input name="mail_host" class="form-control" value="{{ $values['mail_host'] }}" placeholder="smtp.gmail.com"></div>
                <div class="col-md-2"><label class="form-label">Port</label><input name="mail_port" class="form-control" value="{{ $values['mail_port'] }}"></div>
                <div class="col-md-2"><label class="form-label">Enkripsi</label><select name="mail_encryption" class="form-select">
                    @foreach(['tls' => 'TLS', 'ssl' => 'SSL', '' => 'Tidak ada'] as $k => $v)<option value="{{ $k }}" @selected($values['mail_encryption'] === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Username</label><input name="mail_username" class="form-control" value="{{ $values['mail_username'] }}" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="mail_password" class="form-control" placeholder="{{ $values['mail_password'] ? '•••••• (tersimpan)' : '' }}" autocomplete="new-password"></div>
                <div class="col-md-6"><label class="form-label">Alamat pengirim</label><input name="mail_from_address" class="form-control" value="{{ $values['mail_from_address'] }}"></div>
                <div class="col-md-6"><label class="form-label">Nama pengirim</label><input name="mail_from_name" class="form-control" value="{{ $values['mail_from_name'] }}"></div>
                <div class="col-12 small text-muted">Untuk Gmail gunakan <em>App Password</em> (bukan password biasa): smtp.gmail.com, port 587, TLS.</div>
            </div></div>

            <div class="card mb-3"><div class="card-header">WhatsApp</div><div class="card-body row g-3">
                <div class="col-12"><label class="form-label">Cara kirim</label>
                    <select name="wa_driver" class="form-select">
                        <option value="link" @selected($values['wa_driver'] === 'link')>Manual — buka WhatsApp Web/aplikasi dengan pesan siap kirim (gratis)</option>
                        <option value="api" @selected($values['wa_driver'] === 'api')>Otomatis lewat WhatsApp Gateway API (mis. Fonnte, berbayar)</option>
                    </select></div>
                <div class="col-md-7"><label class="form-label">URL API</label><input name="wa_api_url" class="form-control" value="{{ $values['wa_api_url'] }}"></div>
                <div class="col-md-5"><label class="form-label">Token API</label><input type="password" name="wa_api_token" class="form-control" placeholder="{{ $values['wa_api_token'] ? '•••••• (tersimpan)' : '' }}" autocomplete="new-password"></div>
            </div></div>
        </div>

        <div class="col-12">
            <div class="card mb-3"><div class="card-header">Template Pesan Pengingat Tagihan (email & WhatsApp)</div><div class="card-body row g-3">
                <div class="col-12 small text-muted">Kode otomatis: <code>{nama_orang_tua}</code> <code>{nama_siswa}</code> <code>{rincian}</code> <code>{total}</code> <code>{nama_sekolah}</code></div>
                <div class="col-12"><label class="form-label">Subjek email</label><input name="reminder_subject" class="form-control" value="{{ $values['reminder_subject'] }}"></div>
                <div class="col-12"><label class="form-label">Isi pesan</label><textarea name="reminder_template" rows="9" class="form-control font-monospace small">{{ $values['reminder_template'] }}</textarea></div>
            </div></div>
        </div>
    </div>
    <button class="btn btn-brand"><i class="bi bi-save"></i> Simpan Pengaturan</button>
</form>

<div class="card mt-4" style="max-width:520px"><div class="card-header">Tes Email</div><div class="card-body">
    <form method="post" action="{{ route('settings.test-email') }}" class="d-flex gap-2">@csrf
        <input type="email" name="to" class="form-control" placeholder="alamat email tujuan" required>
        <button class="btn btn-outline-primary text-nowrap">Kirim Tes</button>
    </form>
</div></div>
@endsection
