<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Setting;
use App\Services\LegacyImporter;
use App\Services\NumberGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class NumberingAndImportTest extends FinanceTestCase
{
    public function test_custom_receipt_format_and_monthly_reset(): void
    {
        Setting::set('receipt_format', 'R-{YY}{MM}-{SEQ:3}');
        Setting::set('receipt_reset', 'monthly');
        $n = app(NumberGenerator::class);
        $this->assertSame('R-2611-001', $n->next('receipt', '2026-11-05'));
        $this->assertSame('R-2611-002', $n->next('receipt', '2026-11-20'));
        $this->assertSame('R-2612-001', $n->next('receipt', '2026-12-01'));
        $this->assertSame('KW/XII/07', $n->format('KW/{ROM}/{SEQ:2}', Carbon::parse('2026-12-01'), 7));
    }

    public function test_legacy_formula_parsing(): void
    {
        $this->assertSame([9000000, 25.0, 6750000, 1], LegacyImporter::parseAmountCell('=9000000-(9000000*25%)', 6750000, 25));
        $this->assertSame([10350000, 0.0, 10350000, 4], LegacyImporter::parseAmountCell('=2587500*4', 10350000, 75));
        $this->assertSame([8000000, 30.0, 5600000, 1], LegacyImporter::parseAmountCell(5600000, 5600000, 30));
        $this->assertSame([35.0, '25% + 10%'], LegacyImporter::parsePercent('25%, 10%'));
        $this->assertSame([25.0, null], LegacyImporter::parsePercent(0.25));
    }

    public function test_terbilang(): void
    {
        $this->assertSame('dua juta empat ratus tujuh puluh sembilan ribu seratus enam puluh enam', terbilang(2479166));
        $this->assertSame(1250000, parse_money('Rp 1.250.000'));
    }

    public function test_bank_csv_import_skips_duplicates_and_parses_cr_db(): void
    {
        $acc = BankAccount::where('name', 'BCA')->first();
        $csv = "Tanggal,Keterangan,Cabang,Jumlah,Saldo\n"
            ."02/11/2026,TRSF E-BANKING CR 0211/FTSCY/WS95031 2479166 NATHAN,0000,\"2,479,166.00 CR\",\"106,658,955.00\"\n"
            ."03/11/2026,BIAYA ADM,0000,\"10,000.00 DB\",\"106,648,955.00\"\n";
        $file = UploadedFile::fake()->createWithContent('mutasi.csv', $csv);

        $res = $this->post(route('bank.import.preview'), ['bank_account_id' => $acc->id, 'file' => $file])->assertOk();
        $path = $res->viewData('path');
        $payload = ['bank_account_id' => $acc->id, 'path' => $path, 'start_row' => 2, 'col_date' => 0, 'col_desc' => 1,
            'amount_mode' => 'single', 'col_amount' => 3, 'col_balance' => 4, 'date_order' => 'dmy'];
        $this->post(route('bank.import.store'), $payload)->assertRedirect();

        $this->assertSame(2, BankTransaction::count());
        $this->assertSame(2479166, (int) BankTransaction::where('amount_in', '>', 0)->value('amount_in'));
        $this->assertSame(10000, (int) BankTransaction::where('amount_out', '>', 0)->value('amount_out'));

        // impor ulang file yang sama → tidak dobel
        $file2 = UploadedFile::fake()->createWithContent('mutasi.csv', $csv);
        $path2 = $this->post(route('bank.import.preview'), ['bank_account_id' => $acc->id, 'file' => $file2])->viewData('path');
        $this->post(route('bank.import.store'), ['path' => $path2] + $payload);
        $this->assertSame(2, BankTransaction::count());
    }
}
