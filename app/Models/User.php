<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'status',
        'NIK',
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
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Untuk admin panel
        if ($panel->getId() === 'admin') {
            return $this->hasRole('admin') && $this->status === 'active';
        }

        // Untuk user panel
        if ($panel->getId() === 'user') {
            return $this->hasRole('user') && $this->status === 'active';
        }

        return false;
    }

    public function simpanans()
    {
        return $this->hasMany(Simpanan::class);
    }

    public function pinjamans()
    {
        return $this->hasMany(Pinjaman::class);
    }

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class);
    }

    public function getTotalSimpananAttribute()
    {
        return $this->simpanans()->where('status', 'approved')->sum('jumlah');
    }

    public function getTotalPinjamanAktifAttribute()
    {
        return $this->pinjamans()->whereIn('status', ['approved', 'active'])->sum('sisa_pinjaman');
    }
}
