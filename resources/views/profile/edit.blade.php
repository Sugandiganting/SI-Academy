@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<h1 class="page-title mb-3">Profil & Password</h1>
<div class="card" style="max-width:520px"><div class="card-body">
<form method="post" action="{{ route('profile.update') }}">@csrf @method('put')
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="{{ $user->email }}" disabled></div>
    <div class="mb-3"><label class="form-label required">Nama</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
    <div class="mb-3"><label class="form-label required">Password saat ini</label><input type="password" name="current_password" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Password baru (kosongkan bila tidak diganti)</label><input type="password" name="password" class="form-control"></div>
    <div class="mb-3"><label class="form-label">Ulangi password baru</label><input type="password" name="password_confirmation" class="form-control"></div>
    <button class="btn btn-brand">Simpan</button>
</form>
</div></div>
@endsection
