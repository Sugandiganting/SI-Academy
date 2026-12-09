<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ setting('school_name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-bg d-flex align-items-center justify-content-center p-3">
<div class="card shadow-lg" style="max-width:400px;width:100%">
    <div class="card-body p-4">
        <div class="text-center mb-4">
            @if(setting('school_logo'))
                <img src="{{ asset(setting('school_logo')) }}" style="height:70px" class="mb-2">
            @else
                <div class="text-brand mb-2"><i class="bi bi-tree-fill" style="font-size:3rem"></i></div>
            @endif
            <h1 class="h5 mb-0">{{ setting('school_name') }}</h1>
            <div class="text-muted small">Sistem Informasi Keuangan Sekolah</div>
        </div>
        @include('partials.flash')
        <form method="post" action="{{ url('/login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <button class="btn btn-brand w-100">Masuk</button>
        </form>
    </div>
</div>
</body>
</html>
