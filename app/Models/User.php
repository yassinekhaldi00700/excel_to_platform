<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';   // everything: data, users, import, logs
    public const ROLE_EDITOR = 'editor'; // can view + update students
    public const ROLE_CASHIER = 'cashier'; // records payments (manual + batch)
    public const ROLE_VIEWER = 'viewer'; // "Situation" statement only

    public const ROLES = [
        self::ROLE_ADMIN => 'Administrateur',
        self::ROLE_EDITOR => 'Éditeur',
        self::ROLE_CASHIER => 'Agent de paiement',
        self::ROLE_VIEWER => 'Lecteur',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function canEdit(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_EDITOR], true);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Can record payments */
    public function canPay(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_CASHIER], true);
    }

    /** Can open the Fichier Global table and student files */
    public function canSeeTable(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_EDITOR], true);
    }

    /** First page after login, depending on the role */
    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'dashboard',
            self::ROLE_EDITOR => 'students.index',
            self::ROLE_CASHIER => 'payments.index',
            default => 'situation.index',
        };
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function roleClass(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'bg-rose-100 text-rose-800 ring-rose-200',
            self::ROLE_EDITOR => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::ROLE_CASHIER => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }
}
