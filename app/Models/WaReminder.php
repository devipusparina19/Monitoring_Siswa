<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaReminder extends Model
{
    protected $fillable = ['title', 'message', 'day_of_week', 'send_time', 'is_active', 'last_sent_on'];

    protected $casts = ['is_active' => 'boolean'];
}