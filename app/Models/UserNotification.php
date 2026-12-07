<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = ['user_id', 'order_id', 'title', 'body', 'read_at'];
}