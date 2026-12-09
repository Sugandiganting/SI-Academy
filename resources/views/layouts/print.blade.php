<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <style>
        body { font-size: 12px; color: #222; background: #eee; }
        .sheet { background: #fff; max-width: 210mm; margin: 12px auto; padding: 14mm; box-shadow: 0 0 6px rgba(0,0,0,.15); }
        .kop { border-bottom: 3px double #2f7d4f; padding-bottom: 8px; margin-bottom: 12px; }
        .kop .school { font-size: 18px; font-weight: 700; color: #1f5a37; }
        .money { text-align: right; white-space: nowrap; }
        table.table td, table.table th { padding: 4px 6px; }
        .void-stamp { position: absolute; top: 40%; left: 20%; font-size: 64px; color: rgba(220,53,69,.25); transform: rotate(-20deg); font-weight: 800; border: 6px solid rgba(220,53,69,.25); padding: 0 20px; }
        @media print {
            body { background: #fff; }
            .sheet { box-shadow: none; margin: 0; max-width: none; padding: 0; }
            .no-print { display: none !important; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
<div class="no-print text-center my-2">
    <button onclick="window.print()" class="btn btn-sm btn-success">Cetak / Simpan PDF</button>
    <button onclick="history.length > 1 ? history.back() : window.close()" class="btn btn-sm btn-secondary">Kembali</button>
</div>
<div class="sheet position-relative">
    <div class="kop d-flex align-items-center gap-3">
        @if(setting('school_logo'))
            <img src="{{ asset(setting('school_logo')) }}" style="height:60px">
        @endif
        <div>
            <div class="school">{{ setting('school_name') }}</div>
            <div>{{ setting('school_address') }}</div>
            <div>
                @if(setting('school_phone'))Telp: {{ setting('school_phone') }}@endif
                @if(setting('school_email')) · Email: {{ setting('school_email') }}@endif
            </div>
        </div>
    </div>
    @yield('content')
</div>
</body>
</html>
