<?php

namespace App\Http\Controllers;

use App\Mail\ReminderMail;
use App\Models\Setting;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    public function edit(NumberGenerator $numbers)
    {
        $values = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);
        $preview = [];
        foreach (NumberGenerator::TYPES as $t) {
            $preview[$t] = $numbers->preview((string) $values[$t.'_format']);
        }

        return view('settings.edit', compact('values', 'preview'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'receipt_format' => ['required', 'string', 'max:60'],
            'invoice_format' => ['required', 'string', 'max:60'],
            'expense_format' => ['required', 'string', 'max:60'],
            'receipt_reset' => ['required', 'in:yearly,monthly,never'],
            'invoice_reset' => ['required', 'in:yearly,monthly,never'],
            'expense_reset' => ['required', 'in:yearly,monthly,never'],
            'mail_from_address' => ['nullable', 'email'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ], [], ['school_name' => 'nama sekolah', 'receipt_format' => 'format kwitansi', 'logo' => 'logo']);

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            if (in_array($key, ['school_logo', 'mail_password', 'wa_api_token'])) {
                continue;
            }
            if ($key === 'mail_enabled') {
                Setting::set($key, $request->boolean('mail_enabled') ? '1' : '0');

                continue;
            }
            if ($request->has($key)) {
                Setting::set($key, (string) $request->input($key));
            }
        }
        // Password & token hanya diganti bila diisi
        foreach (['mail_password', 'wa_api_token'] as $secret) {
            if ($request->filled($secret)) {
                Setting::set($secret, $request->input($secret));
            }
        }
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $name = 'logo-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads'), $name);
            Setting::set('school_logo', 'uploads/'.$name);
        }
        if ($request->boolean('remove_logo')) {
            Setting::set('school_logo', '');
        }

        return back()->with('success', 'Pengaturan tersimpan.');
    }

    public function testEmail(Request $request)
    {
        $request->validate(['to' => ['required', 'email']]);
        try {
            Mail::to($request->input('to'))->send(new ReminderMail('Tes email - '.Setting::schoolName(), "Ini adalah email percobaan dari sistem keuangan sekolah.\nJika Anda menerima email ini, pengaturan email sudah benar."));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim: '.$e->getMessage());
        }

        return back()->with('success', 'Email percobaan terkirim ke '.$request->input('to').'.');
    }
}
