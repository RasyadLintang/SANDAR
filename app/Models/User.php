<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'admin_id', 'open_time', 'close_time', 'last_order_time', 'is_open'];

    protected $hidden = ['password', 'remember_token'];

    public function menus() { return $this->hasMany(Menu::class, 'seller_id'); }
    public function sellers() { return $this->hasMany(User::class, 'admin_id'); }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'is_open' => 'boolean'];
    }
}