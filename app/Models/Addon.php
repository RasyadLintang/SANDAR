<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    protected $fillable = ['name', 'price', 'is_available'];

    protected $casts = [
        'is_available' => 'boolean',
    ];
}