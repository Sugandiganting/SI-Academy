<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::useBootstrapFive();

        // Hak akses berbasis level pengguna (config/permissions.php)
        foreach (array_keys(config('permissions.permissions', [])) as $perm) {
            Gate::define($perm, fn (User $user) => $user->hasPermission($perm));
        }

        $this->applyMailSettings();
    }

    /** Pakai pengaturan SMTP dari menu Pengaturan bila diaktifkan. */
    protected function applyMailSettings(): void
    {
        try {
            if (Setting::get('mail_enabled') !== '1' || ! Setting::get('mail_host')) {
                return;
            }
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => Setting::get('mail_host'),
                'mail.mailers.smtp.port' => (int) Setting::get('mail_port'),
                'mail.mailers.smtp.username' => Setting::get('mail_username'),
                'mail.mailers.smtp.password' => Setting::get('mail_password'),
                'mail.mailers.smtp.scheme' => Setting::get('mail_encryption') === 'ssl' ? 'smtps' : null,
                'mail.from.address' => Setting::get('mail_from_address') ?: Setting::get('mail_username'),
                'mail.from.name' => Setting::get('mail_from_name') ?: Setting::schoolName(),
            ]);
        } catch (\Throwable) {
            // Database belum siap (mis. saat instalasi awal).
        }
    }
}
