<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleCalendarEvent extends Model
{
    protected $fillable = ['event_id', 'payload_hash'];
}
