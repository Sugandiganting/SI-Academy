<?php

namespace App\Services;

use App\Mail\ReminderMail;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class ReminderService
{
    /** Susun pesan pengingat untuk satu orang tua (semua anaknya). */
    public function compose(Guardian $guardian, bool $overdueOnly = false): array
    {
        $students = $guardian->students()->get();
        $invoices = Invoice::with(['student', 'installments', 'items.feeType'])
            ->whereIn('student_id', $students->pluck('id'))->open()->orderBy('issue_date')->get();

        $lines = [];
        $total = 0;
        foreach ($invoices as $inv) {
            $amount = $overdueOnly ? $inv->overdueAmount() : $inv->outstanding;
            if ($amount <= 0) {
                continue;
            }
            $due = $inv->nextDueDate();
            $lines[] = '- '.$inv->student->name.': '.$inv->title.' — '.rupiah($amount).($due ? ' (jatuh tempo '.tgl($due).')' : '');
            $total += $amount;
        }

        $vars = [
            '{nama_orang_tua}' => $guardian->name,
            '{nama_siswa}' => $students->pluck('name')->implode(', '),
            '{rincian}' => implode("\n", $lines),
            '{total}' => rupiah($total),
            '{nama_sekolah}' => Setting::schoolName(),
        ];

        return [
            'subject' => strtr((string) Setting::get('reminder_subject'), $vars),
            'body' => strtr((string) Setting::get('reminder_template'), $vars),
            'total' => $total,
        ];
    }

    public function sendEmail(Guardian $guardian, bool $overdueOnly = false): Reminder
    {
        $msg = $this->compose($guardian, $overdueOnly);
        $status = 'terkirim';
        $error = null;
        try {
            $emails = $guardian->contactEmails();
            if (! $emails) {
                throw new \RuntimeException('Email orang tua kosong.');
            }
            // Dikirim ke kontak tagihan, ayah & ibu lainnya ditembuskan (CC)
            Mail::to($emails[0])->cc(array_slice($emails, 1))->send(new ReminderMail($msg['subject'], $msg['body']));
        } catch (\Throwable $e) {
            $status = 'gagal';
            $error = $e->getMessage();
        }

        return $this->log($guardian, 'email', implode(', ', $guardian->contactEmails()), $msg, $status, $error);
    }

    public function sendWhatsappApi(Guardian $guardian, bool $overdueOnly = false): Reminder
    {
        $msg = $this->compose($guardian, $overdueOnly);
        $number = $guardian->whatsappNumber();
        $status = 'terkirim';
        $error = null;
        try {
            if (! $number) {
                throw new \RuntimeException('No. WhatsApp orang tua kosong.');
            }
            $token = Setting::get('wa_api_token');
            if (! $token) {
                throw new \RuntimeException('Token WhatsApp API belum diatur di Pengaturan.');
            }
            $res = Http::timeout(20)->withHeaders(['Authorization' => $token])->asForm()
                ->post((string) Setting::get('wa_api_url'), ['target' => $number, 'message' => $msg['body'], 'countryCode' => '62']);
            if (! $res->successful() || $res->json('status') === false) {
                throw new \RuntimeException('Gateway menolak: '.($res->json('reason') ?? $res->body()));
            }
        } catch (\Throwable $e) {
            $status = 'gagal';
            $error = $e->getMessage();
        }

        return $this->log($guardian, 'whatsapp', (string) $number, $msg, $status, $error);
    }

    /** Link wa.me untuk dikirim manual lewat WhatsApp Web/HP. */
    public function whatsappLink(Guardian $guardian, bool $overdueOnly = false): ?string
    {
        $number = $guardian->whatsappNumber();
        if (! $number) {
            return null;
        }
        $msg = $this->compose($guardian, $overdueOnly);
        $this->log($guardian, 'whatsapp', $number, $msg, 'link_dibuka', null);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($msg['body']);
    }

    protected function log(Guardian $guardian, string $channel, string $recipient, array $msg, string $status, ?string $error): Reminder
    {
        return Reminder::create([
            'guardian_id' => $guardian->id,
            'channel' => $channel,
            'recipient' => $recipient ?: '-',
            'subject' => $msg['subject'],
            'message' => $msg['body'],
            'outstanding_amount' => $msg['total'],
            'status' => $status,
            'error' => $error,
            'sent_by' => Auth::id(),
        ]);
    }
}
