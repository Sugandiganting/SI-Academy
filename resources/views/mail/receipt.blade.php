<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222; max-width: 600px">
    <h2 style="color:#1f5a37; margin-bottom:4px">{{ setting('school_name') }}</h2>
    <p>Terima kasih, pembayaran Anda telah kami terima.</p>
    <table cellpadding="4" style="border-collapse: collapse">
        <tr><td>No. Kwitansi</td><td>: <strong>{{ $payment->receipt_no }}</strong></td></tr>
        <tr><td>Tanggal</td><td>: {{ tgl($payment->payment_date, 'd F Y') }}</td></tr>
        <tr><td>Pembayar</td><td>: {{ $payment->payer }}</td></tr>
        <tr><td>Metode</td><td>: {{ $payment->method?->name }}</td></tr>
    </table>
    <table cellpadding="6" style="border-collapse: collapse; width: 100%; margin-top: 10px" border="1">
        <tr style="background:#e8f3ec"><th align="left">Pembayaran</th><th align="right">Jumlah</th></tr>
        @foreach($payment->lines as $l)
            <tr><td>{{ $l->feeType?->name }}{{ $l->description ? ' - '.$l->description : '' }}{{ $l->student ? ' ('.$l->student->name.')' : '' }}</td><td align="right">{{ rupiah($l->amount) }}</td></tr>
        @endforeach
        <tr><th align="right">Total</th><th align="right">{{ rupiah($payment->amount) }}</th></tr>
    </table>
    <p style="margin-top: 16px">{{ setting('receipt_footer') }}</p>
    <p>Hormat kami,<br>{{ setting('receipt_signer') }}<br>{{ setting('school_name') }}</p>
</div>
