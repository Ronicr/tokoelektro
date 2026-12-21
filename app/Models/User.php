<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_KASIR = 'kasir';
    public const ROLE_GUDANG = 'gudang';
    public const ROLE_KEUANGAN = 'keuangan';

    /** Daftar role => label yang ditampilkan di antarmuka. */
    public const ROLES = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_KASIR => 'Kasir',
        self::ROLE_GUDANG => 'Petugas Gudang',
        self::ROLE_KEUANGAN => 'Keuangan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Apakah pengguna memiliki salah satu dari role yang diberikan? */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Label role yang mudah dibaca, mis. "Petugas Gudang". */
    protected function roleLabel(): Attribute
    {
        return Attribute::get(fn () => self::ROLES[$this->role] ?? ucfirst((string) $this->role));
    }

    /** Huruf awal nama untuk avatar. */
    protected function initial(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper(mb_substr($this->name, 0, 1)));
    }
}
