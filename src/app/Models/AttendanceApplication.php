<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_id',
        'user_id',
        'new_work_date',
        'new_work_start',
        'new_work_end',
        'new_resting_time',
        'remark',
        'application_date',
        'approval_date',
    ];

    public function attendance(){
        return  $this->belongsTo(Attendance::class);
    }
}

