<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'aktif' => 'boolean',
        'wajib_ganti_sandi' => 'boolean',
    ];

    // Perpustakaan tempat pengelola ini bertugas (kosong untuk admin dinas)
    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class, 'perpustakaan_id');
    }
}
