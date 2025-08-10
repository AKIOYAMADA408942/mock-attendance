<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_application_id',
        'rest_id',
        'new_resting_start',
        'new_resting_end',
    ];
}
