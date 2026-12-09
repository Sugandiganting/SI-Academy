<?php

/*
|--------------------------------------------------------------------------
| Level pengguna & hak akses
|--------------------------------------------------------------------------
| Untuk menambah level baru cukup tambahkan entri di 'roles' dengan daftar
| permission-nya. '*' berarti semua akses.
*/

return [
    'permissions' => [
        'view' => 'Melihat data & laporan',
        'master' => 'Mengelola data siswa, orang tua, kelas, tahun ajaran',
        'billing' => 'Membuat & mengubah tagihan',
        'payments' => 'Mencatat & membatalkan pembayaran',
        'expenses' => 'Mencatat pengeluaran',
        'bank' => 'Mutasi bank & pencocokan',
        'reminders' => 'Mengirim pengingat tagihan',
        'promotion' => 'Kenaikan kelas',
        'settings' => 'Pengaturan sistem, pengguna, impor data',
    ],

    'roles' => [
        'super_admin' => [
            'label' => 'Super Admin',
            'permissions' => ['*'],
        ],
        'finance' => [
            'label' => 'Admin Keuangan',
            'permissions' => ['view', 'master', 'billing', 'payments', 'expenses', 'bank', 'reminders', 'promotion'],
        ],
        'admin_sekolah' => [
            'label' => 'Admin Sekolah (data siswa)',
            'permissions' => ['view', 'master', 'promotion'],
        ],
        'viewer' => [
            'label' => 'Kepala Sekolah / Yayasan (lihat saja)',
            'permissions' => ['view'],
        ],
    ],
];
