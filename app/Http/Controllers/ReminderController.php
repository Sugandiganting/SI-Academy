<?php

namespace App\Http\Controllers;

use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Setting;
use App\Services\ReminderService;
use App\Support\PerPage;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function __construct(private ReminderService $reminders) {}

    public function index(Request $request)
    {
        $invoices = Invoice::with(['student.guardian', 'student.gradeLevel', 'installments'])->open()
            ->when($request->filled('grade'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('grade_level_id', $request->integer('grade'))))
            ->get();

        $noGuardian = $invoices->filter(fn ($i) => ! $i->student->guardian_id)->pluck('student')->unique('id');

        $rows = $invoices->filter(fn ($i) => $i->student->guardian_id)
            ->groupBy(fn ($i) => $i->student->guardian_id)
            ->map(function ($invs) {
                $g = $invs->first()->student->guardian;

                return (object) [
                    'guardian' => $g,
                    'students' => $invs->pluck('student')->unique('id'),
                    'outstanding' => $invs->sum('outstanding'),
                    'overdue' => $invs->sum(fn ($i) => $i->overdueAmount()),
                    'last' => Reminder::where('guardian_id', $g->id)->latest()->first(),
                ];
            })
            ->when($request->boolean('overdue'), fn ($c) => $c->filter(fn ($r) => $r->overdue > 0))
            ->sortByDesc('outstanding')->values();

        return view('reminders.index', [
            'rows' => PerPage::paginate($rows),
            'noGuardian' => $noGuardian,
            'grades' => GradeLevel::ordered()->get(),
            'waApi' => Setting::get('wa_driver') === 'api' && Setting::get('wa_api_token'),
            'mailReady' => Setting::get('mail_enabled') === '1',
        ]);
    }

    public function sendEmail(Request $request)
    {
        $request->validate(['guardians' => ['required', 'array']], ['guardians.required' => 'Pilih minimal satu orang tua.']);
        $ok = 0;
        $fail = [];
        foreach (Guardian::whereIn('id', $request->input('guardians'))->get() as $g) {
            $r = $this->reminders->sendEmail($g, $request->boolean('overdue_only'));
            if ($r->status === 'terkirim') {
                $ok++;
            } else {
                $fail[] = e($g->name).': '.e($r->error);
            }
        }

        return back()->with('success', "{$ok} email pengingat terkirim.")
            ->with('warning', $fail ? 'Gagal:<br>'.implode('<br>', $fail) : null);
    }

    public function sendWhatsapp(Request $request)
    {
        $request->validate(['guardians' => ['required', 'array']], ['guardians.required' => 'Pilih minimal satu orang tua.']);
        $ok = 0;
        $fail = [];
        foreach (Guardian::whereIn('id', $request->input('guardians'))->get() as $g) {
            $r = $this->reminders->sendWhatsappApi($g, $request->boolean('overdue_only'));
            if ($r->status === 'terkirim') {
                $ok++;
            } else {
                $fail[] = e($g->name).': '.e($r->error);
            }
        }

        return back()->with('success', "{$ok} pesan WhatsApp terkirim.")
            ->with('warning', $fail ? 'Gagal:<br>'.implode('<br>', $fail) : null);
    }

    public function waLink(Request $request, Guardian $guardian)
    {
        $link = $this->reminders->whatsappLink($guardian, $request->boolean('overdue_only'));
        if (! $link) {
            return back()->with('error', 'Nomor WhatsApp orang tua belum diisi.');
        }

        return redirect()->away($link);
    }

    public function history()
    {
        return view('reminders.history', [
            'reminders' => Reminder::with(['guardian', 'sender'])->latest()->paginate(per_page(50))->withQueryString(),
        ]);
    }
}
