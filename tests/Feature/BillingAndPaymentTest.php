<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;

class BillingAndPaymentTest extends FinanceTestCase
{
    public function test_invoice_totals_with_combined_discount(): void
    {
        $s = $this->student();
        $inv = app(BillingService::class)->create(
            ['student_id' => $s->id, 'title' => 'Biaya Sekolah', 'issue_date' => '2026-07-01'],
            [
                ['fee_type_id' => $this->fee('Tuition Fee'), 'quantity' => 1, 'unit_price' => '40.000.000', 'discount_percent' => 35, 'discount_note' => '25% + 10%'],
                ['fee_type_id' => $this->fee('Uniform'), 'quantity' => 2, 'unit_price' => 500000, 'discount_percent' => 0],
            ],
        );

        $this->assertSame(26_000_000 + 1_000_000, (int) $inv->total_amount);
        $this->assertSame('belum_bayar', $inv->status);
        $this->assertSame(14_000_000, (int) $inv->items[0]->discount_amount);
        $this->assertMatchesRegularExpression('#^INV/\d{4}/\d{2}/0001$#', $inv->number);
    }

    public function test_installments_must_match_total(): void
    {
        $s = $this->student();
        $this->expectException(ValidationException::class);
        app(BillingService::class)->create(
            ['student_id' => $s->id, 'title' => 'X', 'issue_date' => '2026-07-01'],
            [['fee_type_id' => $this->fee('Tuition Fee'), 'unit_price' => 1000000]],
            [['label' => 'A', 'due_date' => '2026-08-01', 'amount' => 400000], ['label' => 'B', 'due_date' => '2026-09-01', 'amount' => 400000]],
        );
    }

    public function test_split_installments_puts_rounding_on_last(): void
    {
        $rows = BillingService::splitInstallments(10_000_000, 3, '2026-07-10', 3);
        $this->assertSame([3333333, 3333333, 3333334], array_column($rows, 'amount'));
        $this->assertSame('2027-01-10', $rows[2]['due_date']);
    }

    public function test_partial_payment_then_void_restores_outstanding(): void
    {
        $s = $this->student();
        $inv = app(BillingService::class)->create(
            ['student_id' => $s->id, 'title' => 'Biaya', 'issue_date' => '2026-07-01'],
            [['fee_type_id' => $this->fee('Tuition Fee'), 'unit_price' => 10_000_000]],
            BillingService::splitInstallments(10_000_000, 4, '2026-07-10', 3, 'Term'),
        );
        $item = $inv->items->first();

        $payment = app(PaymentService::class)->create(
            ['payment_date' => '2026-07-05', 'student_id' => $s->id, 'payment_method_id' => $this->method()],
            [['invoice_item_id' => $item->id, 'amount' => '3.000.000']],
        );
        $inv->refresh();
        $this->assertSame(3_000_000, (int) $inv->paid_amount);
        $this->assertSame('sebagian', $inv->status);
        $schedule = $inv->installmentSchedule();
        $this->assertSame('lunas', $schedule[0]['status']);
        $this->assertSame('sebagian', $schedule[1]['status']);
        $this->assertMatchesRegularExpression('#^KW/2026/07/0001$#', $payment->receipt_no);

        app(PaymentService::class)->void($payment, 'salah input');
        $inv->refresh();
        $this->assertSame(0, (int) $inv->paid_amount);
        $this->assertSame('belum_bayar', $inv->status);
    }

    public function test_cannot_overpay_an_item(): void
    {
        $s = $this->student();
        $inv = app(BillingService::class)->create(
            ['student_id' => $s->id, 'title' => 'Biaya', 'issue_date' => '2026-07-01'],
            [['fee_type_id' => $this->fee('Uniform'), 'unit_price' => 500_000]],
        );
        $this->expectException(ValidationException::class);
        app(PaymentService::class)->create(
            ['payment_date' => '2026-07-05', 'payment_method_id' => $this->method()],
            [['invoice_item_id' => $inv->items[0]->id, 'amount' => 600_000]],
        );
    }

    public function test_payment_endpoint_with_guardian_paying_two_children(): void
    {
        $a = $this->student();
        $b = $this->student(['guardian_id' => $a->guardian_id]);
        $billing = app(BillingService::class);
        $ia = $billing->create(['student_id' => $a->id, 'title' => 'A', 'issue_date' => '2026-07-01'], [['fee_type_id' => $this->fee('Tuition Fee'), 'unit_price' => 1_000_000]]);
        $ib = $billing->create(['student_id' => $b->id, 'title' => 'B', 'issue_date' => '2026-07-01'], [['fee_type_id' => $this->fee('Tuition Fee'), 'unit_price' => 2_000_000]]);

        $this->getJson(route('lookup.open-items', ['guardian_id' => $a->guardian_id]))->assertOk()->assertJsonCount(2);

        $this->post(route('payments.store'), [
            'mode' => 'guardian', 'guardian_id' => $a->guardian_id, 'payment_date' => '2026-08-01',
            'payment_method_id' => $this->method(),
            'lines' => [
                ['invoice_item_id' => $ia->items[0]->id, 'amount' => '1.000.000'],
                ['invoice_item_id' => $ib->items[0]->id, 'amount' => '500.000'],
            ],
            'extra' => [['fee_type_id' => $this->fee('Catering'), 'description' => 'Makan', 'amount' => '75.000']],
        ])->assertRedirect();

        $p = Payment::latest('id')->first();
        $this->assertSame(1_575_000, (int) $p->amount);
        $this->assertSame('lunas', $ia->fresh()->status);
        $this->assertSame('sebagian', $ib->fresh()->status);
        $this->assertSame(3, $p->lines()->count());
    }

    public function test_bulk_billing_appends_to_same_title(): void
    {
        $s1 = $this->student();
        $s2 = $this->student();
        $common = ['fee_type_id' => $this->fee('Catering'), 'title' => 'Catering Desember 2026', 'issue_date' => '2026-12-01', 'service_date' => '2026-12-01'];
        $rows = [['student_id' => $s1->id, 'unit_price' => 25000], ['student_id' => $s2->id, 'unit_price' => 25000]];

        $r1 = app(BillingService::class)->bulk($common, $rows, 'append');
        $r2 = app(BillingService::class)->bulk(['service_date' => '2026-12-02'] + $common, [$rows[0]], 'append');

        $this->assertSame(['created' => 2, 'appended' => 0], $r1);
        $this->assertSame(['created' => 0, 'appended' => 1], $r2);
        $inv = Invoice::where('student_id', $s1->id)->first();
        $this->assertSame(50000, (int) $inv->total_amount);
        $this->assertCount(2, $inv->items);
    }

    public function test_invoice_cannot_be_voided_when_paid(): void
    {
        $s = $this->student();
        $inv = app(BillingService::class)->create(['student_id' => $s->id, 'title' => 'A', 'issue_date' => '2026-07-01'], [['fee_type_id' => $this->fee('Uniform'), 'unit_price' => 100000]]);
        app(PaymentService::class)->create(['payment_date' => '2026-07-02', 'payment_method_id' => $this->method()], [['invoice_item_id' => $inv->items[0]->id, 'amount' => 100000]]);
        $this->post(route('invoices.void', $inv), ['reason' => 'tes'])->assertSessionHasErrors();
        $this->assertNull($inv->fresh()->voided_at);
    }
}
