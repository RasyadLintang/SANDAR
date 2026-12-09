<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'seller_id',
        'name',
        'price',
        'stock',
        'is_available',
        'image_url',
        'prep_minutes',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // [ADDON] daftar add-on milik menu ini
    public function addons()
    {
        return $this->hasMany(Addon::class);
    }
}
