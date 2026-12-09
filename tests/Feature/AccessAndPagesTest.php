<?php

namespace Tests\Feature;

use App\Models\User;

class AccessAndPagesTest extends FinanceTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('images/logo.png', false);
    }

    public function test_all_main_pages_render_for_admin(): void
    {
        $s = $this->student();
        foreach (['/', '/siswa', '/siswa/tambah', "/siswa/{$s->id}", '/orang-tua', '/tagihan', '/tagihan/buat', '/tagihan/massal',
            '/pembayaran', '/pembayaran/baru', '/pengeluaran', '/pengeluaran/tambah', '/mutasi-bank', '/mutasi-bank/impor',
            '/laporan/pemasukan', '/laporan/tunggakan', '/laporan/rekap-siswa', '/laporan/pengeluaran', '/laporan/arus-kas',
            "/laporan/kartu-siswa/{$s->id}", '/pengingat', '/kenaikan-kelas', '/pengaturan', '/pengguna', '/log-aktivitas',
            '/impor-data', '/referensi/kelas', '/referensi/jenis-biaya'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_viewer_can_view_but_not_record_payments(): void
    {
        $viewer = User::create(['name' => 'Kepsek', 'email' => 'kepsek@example.com', 'password' => 'password123', 'role' => 'viewer']);
        $this->actingAs($viewer);
        $this->get('/laporan/pemasukan')->assertOk();
        $this->get('/pembayaran/baru')->assertForbidden();
        $this->get('/pengaturan')->assertForbidden();
        $this->post(route('payments.store'), [])->assertForbidden();
    }

    public function test_inactive_user_cannot_login(): void
    {
        auth()->logout();
        User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'password123', 'role' => 'finance', 'is_active' => false]);
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_excel_exports_download(): void
    {
        $this->get('/laporan/pemasukan?export=xlsx')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get('/siswa/export')->assertOk();
    }
}
