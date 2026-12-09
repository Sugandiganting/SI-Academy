<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\BankAccount;
use App\Models\ExpenseCategory;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@trihitaalam.sch.id'], [
            'name' => 'Super Admin',
            'password' => 'admin12345',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        AcademicYear::firstOrCreate(['name' => '2026-2027'], [
            'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true,
        ]);

        $grades = [
            ['Playgroup', 'Playgroup', 'Early Years'], ['Pre-K', 'Pre-Kindergarten', 'Early Years'],
            ['K1', 'Kindergarten 1', 'Early Years'], ['K2', 'Kindergarten 2', 'Early Years'],
        ];
        for ($i = 1; $i <= 12; $i++) {
            $grades[] = ['G'.$i, 'Grade '.$i, $i <= 6 ? 'Primary' : ($i <= 9 ? 'Secondary' : 'High School')];
        }
        foreach ($grades as $i => [$code, $name, $stage]) {
            GradeLevel::firstOrCreate(['code' => $code], ['name' => $name, 'stage' => $stage, 'sort_order' => ($i + 1) * 10]);
        }

        $fees = ['Registration Fee', 'Matriculation Fee', 'Tuition Fee', 'Building Fund', 'Annual Fee', 'Uniform',
            'Catering', 'Ekskul/Tutoring Class', 'Excursion', 'Graduation Package', 'Shadow Teacher',
            'Visitor Program', 'Kids Club', 'Summer Camp', 'Tiket Performing Arts', 'Lainnya'];
        foreach ($fees as $i => $name) {
            FeeType::firstOrCreate(['name' => $name], ['sort_order' => ($i + 1) * 10]);
        }

        $bca = BankAccount::firstOrCreate(['name' => 'BCA'], ['bank_name' => 'BCA']);
        $mandiri = BankAccount::firstOrCreate(['name' => 'Mandiri'], ['bank_name' => 'Mandiri']);
        $methods = [
            ['Tunai', null], ['Transfer Bank BCA', $bca->id], ['Transfer Bank Mandiri', $mandiri->id],
            ['QRIS', $bca->id], ['Kartu Debit/Kredit', $bca->id],
        ];
        foreach ($methods as $i => [$name, $bank]) {
            PaymentMethod::firstOrCreate(['name' => $name], ['bank_account_id' => $bank, 'sort_order' => ($i + 1) * 10]);
        }

        foreach (['Gaji & Honor', 'Operasional Kantor', 'ATK & Cetak', 'Listrik, Air & Internet', 'Pemeliharaan Gedung',
            'Kegiatan Siswa', 'Konsumsi / Catering', 'Transportasi', 'Pajak', 'Refund ke Orang Tua', 'Lainnya'] as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }
    }
}
