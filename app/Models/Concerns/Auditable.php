<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Mencatat setiap penambahan, perubahan, dan penghapusan data ke tabel audit_logs.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'tambah', null, $m->getAttributes()));
        static::updated(function (Model $m) {
            $changes = collect($m->getChanges())->except(['updated_at', 'created_at'])->all();
            if (! $changes) {
                return;
            }
            $old = collect($m->getOriginal())->only(array_keys($changes))->all();
            static::writeAudit($m, 'ubah', $old, $changes);
        });
        static::deleted(fn (Model $m) => static::writeAudit($m, 'hapus', $m->getAttributes(), null));
    }

    protected static function writeAudit(Model $m, string $action, ?array $old, ?array $new): void
    {
        $hidden = ['password', 'remember_token'];
        $clean = fn (?array $a) => $a === null ? null : collect($a)->except($hidden)->all();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => class_basename($m),
            'auditable_id' => $m->getKey(),
            'description' => method_exists($m, 'auditLabel') ? $m->auditLabel() : null,
            'old_values' => $clean($old),
            'new_values' => $clean($new),
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
            'created_at' => now(),
        ]);
    }
}
