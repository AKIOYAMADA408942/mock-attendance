<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Rest;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //今月分の勤怠を登録
        $this_month_date = Carbon::now()->startOfMonth();
        $days_in_month = $this_month_date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            for($id=2; $id<=30; $id++)
            {
                if($this_month_date->format('w') !== '0' && $this_month_date->format('w') !== '6')
                {
                    $attendance = Attendance::create([
                        'user_id' => $id,
                        'date' => $this_month_date->copy()->toDateString(),
                        'work_start' => '09:00:00',
                        'work_end' => '18:00:00',
                        'resting_time' => '01:00:00',
                    ]);

                    Rest::create([
                        'user_id' => $id,
                        'attendance_id' => $attendance->id,
                        'resting_start' => '12:30:00',
                        'resting_end' => '13:30:00',
                    ]);
                }
            }
            $this_month_date->addDay();
        }
    

        //先月分の勤怠を登録
        $now = Carbon::now();
        $last_month_date = $now->subMonth()->startOfMonth();
        $days_in_month = $last_month_date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            for($id=1; $id<=30; $id++)
            {
                if($last_month_date->format('w') !== '0' && $last_month_date->format('w') !== '6')
                {
                    $attendance = Attendance::create([
                        'user_id' => $id,
                        'date' => $last_month_date->copy()->toDateString(),
                        'work_start' => '09:00:00',
                        'work_end' => '18:00:00',
                        'resting_time' => '01:00:00',
                    ]);

                    Rest::create([
                        'user_id' => $id,
                        'attendance_id' => $attendance->id,
                        'resting_start' => '12:30:00',
                        'resting_end' => '13:30:00',
                    ]);
                }
            }
            $last_month_date->addDay();
        }

        //来月分の勤怠を登録
        $now = Carbon::now();
        $next_month_date = $now->addMonth()->startOfMonth();
        $days_in_month = $next_month_date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            for($id=1; $id<=30; $id++)
            {
                if($next_month_date->format('w') !== '0' && $next_month_date->format('w') !== '6')
                {
                    $attendance = Attendance::create([
                        'user_id' => $id,
                        'date' => $next_month_date->copy()->toDateString(),
                        'work_start' => '09:00:00',
                        'work_end' => '18:00:00',
                        'resting_time' => '01:00:00',
                    ]);

                    Rest::create([
                        'user_id' => $id,
                        'attendance_id' => $attendance->id,
                        'resting_start' => '12:30:00',
                        'resting_end' => '13:30:00',
                    ]);
                }
            }
             $next_month_date->addDay();
        }
    }
}
