<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
   protected $fillable = ['phone', 'message', 'status', 'response',
                       'collection_id', 'farmer_id', 'farmer_name', 'route_name'];
}