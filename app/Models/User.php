<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    const ROLES = ['admin' => 'Admin', 'editor' => 'Editor', 'viewer' => 'Viewer'];

    protected $fillable = ['name', 'email', 'password', 'role'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'must_change_password' => 'boolean',
            'two_factor_enabled'   => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function canEdit(): bool { return in_array($this->role, ['admin', 'editor'], true); }
    public function getRoleLabelAttribute(): string { return self::ROLES[$this->role] ?? ucfirst((string) $this->role); }
}
