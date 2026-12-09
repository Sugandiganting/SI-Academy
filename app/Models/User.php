<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];

    protected $attributes = ['role' => 'finance', 'is_active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasPermission(string $permission): bool
    {
        $perms = config('permissions.roles.'.$this->role.'.permissions', []);

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return config('permissions.roles.'.$this->role.'.label', $this->role);
    }

    public function auditLabel(): string
    {
        return 'Pengguna '.$this->email;
    }
}
