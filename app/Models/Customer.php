<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** Akun pembeli toko. Terpisah total dari akun admin (tabel & guard sendiri). */
class Customer extends Authenticatable
{
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }
}
