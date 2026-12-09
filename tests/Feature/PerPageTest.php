<?php

namespace Tests\Feature;

class PerPageTest extends FinanceTestCase
{
    public function test_rows_per_page_can_be_chosen_including_all(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->student();
        }

        $this->get(route('students.index', ['per_page' => 10]))->assertOk()
            ->assertSee('<option value="10" selected', false)
            ->assertSee('Menampilkan <strong>1–10</strong>', false)
            ->assertSee('dari <strong>12</strong> siswa', false);

        // Pilihan diingat saat kembali ke halaman tanpa parameter
        $this->get(route('students.index'))->assertOk()->assertSee('Menampilkan <strong>1–10</strong>', false);

        $this->get(route('students.index', ['per_page' => 'semua']))->assertOk()
            ->assertSee('<option value="semua" selected', false)
            ->assertSee('Menampilkan semua <strong>12</strong> siswa', false);

        // Nilai tidak dikenal diabaikan (memakai pilihan tersimpan)
        $this->get(route('students.index', ['per_page' => 999999]))->assertOk()->assertSee('Menampilkan semua <strong>12</strong> siswa', false);
    }

    public function test_every_list_page_shows_the_selector(): void
    {
        foreach (['students.index', 'guardians.index', 'invoices.index', 'payments.index', 'expenses.index', 'audit.index',
            'reminders.index', 'reminders.history', 'bank.index', 'reports.outstanding', 'reports.per-student'] as $name) {
            $this->get(route($name, ['per_page' => 10]))->assertOk()->assertSee('name="per_page"', false);
        }
    }
}
