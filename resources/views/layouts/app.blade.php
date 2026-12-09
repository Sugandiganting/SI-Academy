<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ setting('school_name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tom-select/tom-select.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=2">
    @stack('head')
</head>
<body>
@php $u = auth()->user(); @endphp
<nav class="sidebar">
    <div class="brand d-flex align-items-center gap-2">
        @if(setting('school_logo'))
            <img src="{{ asset(setting('school_logo')) }}" alt="" style="height:38px;width:38px;object-fit:contain;background:#fff;border-radius:8px;padding:2px">
        @else
            <div class="bg-white text-brand rounded d-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-tree-fill fs-5"></i></div>
        @endif
        <div>
            <div class="name">{{ setting('school_name') }}</div>
            <small>Sistem Keuangan Sekolah</small>
        </div>
    </div>
    @php
        $menu = [
            ['label' => null, 'items' => [
                ['Dashboard', 'dashboard', 'bi-speedometer2', 'view', 'dashboard'],
            ]],
            ['label' => 'Data Master', 'items' => [
                ['Siswa', 'students.index', 'bi-people', 'view', 'students.*'],
                ['Orang Tua / Wali', 'guardians.index', 'bi-person-vcard', 'view', 'guardians.*'],
                ['Kelas', ['ref.index', 'kelas'], 'bi-diagram-3', 'view', 'ref/kelas'],
                ['Tahun Ajaran', ['ref.index', 'tahun-ajaran'], 'bi-calendar3', 'view', 'ref/tahun-ajaran'],
                ['Kenaikan Kelas', 'promotion.index', 'bi-arrow-up-circle', 'promotion', 'promotion.*'],
            ]],
            ['label' => 'Keuangan', 'items' => [
                ['Tagihan', 'invoices.index', 'bi-receipt', 'view', 'invoices.index|invoices.show|invoices.create|invoices.edit'],
                ['Tagihan Massal', 'invoices.bulk', 'bi-ui-checks', 'billing', 'invoices.bulk*'],
                ['Pembayaran', 'payments.index', 'bi-cash-coin', 'view', 'payments.*'],
                ['Pengeluaran', 'expenses.index', 'bi-wallet2', 'view', 'expenses.*'],
                ['Mutasi Bank', 'bank.index', 'bi-bank', 'view', 'bank.*'],
                ['Pengingat Tagihan', 'reminders.index', 'bi-bell', 'view', 'reminders.*'],
            ]],
            ['label' => 'Laporan', 'items' => [
                ['Pemasukan Bulanan', 'reports.income', 'bi-graph-up', 'view', 'reports.income'],
                ['Tunggakan', 'reports.outstanding', 'bi-exclamation-triangle', 'view', 'reports.outstanding'],
                ['Rekap per Siswa', 'reports.per-student', 'bi-table', 'view', 'reports.per-student|reports.statement'],
                ['Pengeluaran', 'reports.expenses', 'bi-pie-chart', 'view', 'reports.expenses'],
                ['Arus Kas', 'reports.cashflow', 'bi-arrow-left-right', 'view', 'reports.cashflow'],
            ]],
            ['label' => 'Pengaturan', 'items' => [
                ['Jenis Biaya', ['ref.index', 'jenis-biaya'], 'bi-tags', 'view', 'ref/jenis-biaya'],
                ['Metode Bayar', ['ref.index', 'metode-bayar'], 'bi-credit-card', 'view', 'ref/metode-bayar'],
                ['Rekening Bank', ['ref.index', 'rekening'], 'bi-safe', 'view', 'ref/rekening'],
                ['Kategori Pengeluaran', ['ref.index', 'kategori-pengeluaran'], 'bi-bookmarks', 'view', 'ref/kategori-pengeluaran'],
                ['Pengaturan Sistem', 'settings.edit', 'bi-gear', 'settings', 'settings.*'],
                ['Pengguna', 'users.index', 'bi-person-gear', 'settings', 'users.*'],
                ['Impor Data & Backup', 'import.index', 'bi-upload', 'settings', 'import.*'],
                ['Log Aktivitas', 'audit.index', 'bi-clock-history', 'settings', 'audit.*'],
            ]],
        ];
        $isActive = function ($pattern) {
            if (str_starts_with($pattern, 'ref/')) {
                return request()->routeIs('ref.*') && request()->route('type') === substr($pattern, 4);
            }
            foreach (explode('|', $pattern) as $p) { if (request()->routeIs($p)) return true; }
            return false;
        };
    @endphp
    <div class="pb-4">
    @foreach($menu as $group)
        @php $visible = collect($group['items'])->filter(fn($i) => $u->can($i[3])); @endphp
        @if($visible->isNotEmpty())
            @if($group['label'])<div class="menu-label">{{ $group['label'] }}</div>@endif
            @foreach($visible as [$label, $route, $icon, $perm, $pattern])
                <a href="{{ is_array($route) ? route($route[0], $route[1]) : route($route) }}" class="nav-link {{ $isActive($pattern) ? 'active' : '' }}">
                    <i class="bi {{ $icon }}"></i> {{ $label }}
                </a>
            @endforeach
        @endif
    @endforeach
    </div>
</nav>

<div class="main">
    <div class="topbar d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
        <div class="text-muted small d-none d-md-block">
            Tahun ajaran aktif: <strong>{{ \App\Models\AcademicYear::active()?->name ?? '-' }}</strong>
        </div>
        <div class="ms-auto d-flex align-items-center gap-2">
            @can('payments')
                <a href="{{ route('payments.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg"></i> Pembayaran</a>
            @endcan
            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> {{ $u->name }}
                    <span class="badge text-bg-secondary badge-soft d-none d-sm-inline">{{ $u->role_label }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-key"></i> Ubah password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="content">
        @include('partials.flash')
        @yield('content')
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/tom-select/tom-select.complete.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}?v=1"></script>
@stack('scripts')
<script defer src="{{ asset('vendor/alpine/alpine.min.js') }}"></script>
</body>
</html>
