<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Nilai bawaan bila belum diatur di menu Pengaturan. */
    public const DEFAULTS = [
        'school_name' => 'Trihita Alam Eco School',
        'school_address' => '',
        'school_phone' => '',
        'school_email' => '',
        'school_logo' => '',
        'receipt_format' => 'KW/{YYYY}/{MM}/{SEQ:4}',
        'receipt_reset' => 'yearly',
        'invoice_format' => 'INV/{YYYY}/{MM}/{SEQ:4}',
        'invoice_reset' => 'yearly',
        'expense_format' => 'EXP/{YYYY}/{MM}/{SEQ:4}',
        'expense_reset' => 'yearly',
        'receipt_footer' => 'Terima kasih atas pembayaran Anda.',
        'receipt_signer' => 'Bagian Keuangan',
        'mail_enabled' => '0',
        'mail_host' => '',
        'mail_port' => '587',
        'mail_username' => '',
        'mail_password' => '',
        'mail_encryption' => 'tls',
        'mail_from_address' => '',
        'mail_from_name' => 'Trihita Alam Eco School',
        'wa_driver' => 'link',
        'wa_api_url' => 'https://api.fonnte.com/send',
        'wa_api_token' => '',
        'reminder_subject' => 'Informasi Tagihan Sekolah - {nama_siswa}',
        'reminder_template' => "Yth. Bapak/Ibu {nama_orang_tua},\n\nBerikut informasi tagihan sekolah untuk ananda {nama_siswa}:\n{rincian}\n\nTotal tagihan belum dibayar: {total}\n\nMohon dapat melakukan pembayaran. Abaikan pesan ini apabila sudah membayar.\nTerima kasih.\n\n{nama_sekolah}",
    ];

    public static function get(string $key, $default = null)
    {
        $all = static::allCached();

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    public static function allCached(): array
    {
        return Cache::rememberForever('settings.all', function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function schoolName(): string
    {
        return (string) static::get('school_name');
    }
}
