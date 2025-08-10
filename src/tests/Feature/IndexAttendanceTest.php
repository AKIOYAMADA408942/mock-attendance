<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Rest;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class IndexAttendanceTest extends TestCase
{
    use DatabaseMigrations;

    //9 勤怠一覧情報取得機能

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $this->user->email_verified_at = now();
        $this->user->update();
    }
    
    //自分が行った勤怠情報が全て表示されている。
    public function test_all_attendance_display()
    {
        //今月の勤怠データを登録する
        $date = Carbon::now()->startOfMonth();
        $days_in_month = $date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            if($date->format('w') !== '0' && $date->format('w') !== '6')
            {
                $attendance = Attendance::create([
                    'user_id' => $this->user->id,
                    'date' => $date->copy()->toDateString(),
                    'work_start' => '09:00:00',
                    'work_end' => '18:00:00',
                    'resting_time' => '01:00:00',
                ]);
            }
            $days_month[] = $date->copy()->isoFormat('MM/DD(ddd)');
            $date->addDay();
        }
        
        $response = $this->actingAs($this->user)->get('/attendance/list');
        $response->assertStatus(200);

        //今月の日にちが全て表示されているのを確認
        foreach($days_month as $day)
        {
            $response->assertSeeText($day);
        }

        //今月の勤怠が表示されているのを確認
        $search_date = Carbon::now()->format('Y-m');
        $attendances = Attendance::where('user_id',$this->user->id)->where('date','like', $search_date . '%')->get();

        foreach($attendances as $attendance)
        {
            $day = new Carbon($attendance->date);
            $work_end = new Carbon($attendance->work_end);
            $work_start = new Carbon($attendance->work_start);
            $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
            $resting_time = new Carbon($attendance->resting_time);

            if($attendance->resting_time === null){
                $work_time = new Carbon($work_time);
                $work_time = $work_time->format('H:i');
            }else{
                $work_time = $work_time->diff($resting_time)->format('%H:%I');
            }

            $day = $day->isoFormat('MM/DD(ddd)');
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //日付と勤怠時刻が順番に表示されているか確認
            $response->assertSeeTextInOrder([
                $day,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }
    //勤怠一覧画面に遷移した際に現在の月が表示される
    public function test_display_this_month()
    {
        $search_date = Carbon::now()->format('Y/m');

        $response = $this->actingAs($this->user)->get('/attendance/list');
        $response->assertStatus(200);
        $response->assertSeeText($search_date);
    }

    //「前月」を押下したときに表示月の前月の情報が表示される
    public function test_display_attendance_in_last_month(){
        //先月の勤怠データを登録する
        $date = Carbon::now()->subMonth()->startOfMonth();
        $days_in_month = $date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            if($date->format('w') !== '0' && $date->format('w') !== '6')
            {
                $attendance = Attendance::create([
                    'user_id' => $this->user->id,
                    'date' => $date->copy()->toDateString(),
                    'work_start' => '09:00:00',
                    'work_end' => '18:00:00',
                    'resting_time' => '01:00:00',
                ]);
            }
            $days_last_month[] = $date->copy()->isoFormat('MM/DD(ddd)');
            $date->addDay();
        }

        $last_month = Carbon::now()->subMonth();
        $search_date = Carbon::now()->format('Y/m');
        $response = $this->actingAs($this->user)->get('/attendance/list');
        $response->assertStatus(200);
        //先月のボタン表示および先月の年月を確認
        $response->assertSeeInOrder(['<input','value',$last_month->copy()->format('Y-m'),'<button','先月','</button>'], false);

        $search_month = $last_month->copy()->format('Y/m');
        $uri = 'attendance/list?search_date=' .$last_month->copy()->format('Y-m');
        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($search_month);
        $response->assertSeeInOrder(['<input','value',$last_month->copy()->subMonth()->format('Y-m'),'<button','先月','</button>'], false);

         //先月の日にちが全て表示されているのを確認
        foreach($days_last_month as $day)
        {
            $response->assertSeeText($day);
        }

        //先月の勤怠が表示されているのを確認
        $attendances = Attendance::where('user_id',$this->user->id)->where('date','like', $last_month->copy()->format('Y-m') . '%')->get();

        foreach($attendances as $attendance)
        {
            $day = new Carbon($attendance->date);
            $work_end = new Carbon($attendance->work_end);
            $work_start = new Carbon($attendance->work_start);
            $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
            $resting_time = new Carbon($attendance->resting_time);

            if($attendance->resting_time === null){
                $work_time = new Carbon($work_time);
                $work_time = $work_time->format('H:i');
            }else{
                $work_time = $work_time->diff($resting_time)->format('%H:%I');
            }

            $day = $day->isoFormat('MM/DD(ddd)');
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //勤怠の日付と時刻が順番に表示されているか確認
            $response->assertSeeTextInOrder([
                $day,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }

     //「翌月」を押下したときに表示月の前月の情報が表示される
    public function test_display_attendance_in_next_month(){
        //翌月の勤怠データを登録する
        $date = Carbon::now()->addMonth()->startOfMonth();
        $days_in_month = $date->copy()->daysInMonth;

        for($i=1; $i<=$days_in_month; $i++)
        {
            if($date->format('w') !== '0' && $date->format('w') !== '6')
            {
                $attendance = Attendance::create([
                    'user_id' => $this->user->id,
                    'date' => $date->copy()->toDateString(),
                    'work_start' => '09:00:00',
                    'work_end' => '18:00:00',
                    'resting_time' => '01:00:00',
                ]);
            }
            $days_next_month[] = $date->copy()->isoFormat('MM/DD(ddd)');
            $date->addDay();
        }

        $next_month = Carbon::now()->addMonth();
        $search_date = Carbon::now()->format('Y/m');
        $response = $this->actingAs($this->user)->get('/attendance/list');
        $response->assertStatus(200);
        //翌月のボタン表示および翌月の年月を確認
        $response->assertSeeInOrder(['<input','value',$next_month->copy()->format('Y-m'),'<button','翌月','</button>'], false);

        $search_month = $next_month->copy()->format('Y/m');
        $uri = 'attendance/list?search_date=' .$next_month->copy()->format('Y-m');
        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($search_month);
        $response->assertSeeInOrder(['<input','value',$next_month->copy()->addMonth()->format('Y-m'),'<button','翌月','</button>'], false);

         //翌月の日にちが全て表示されているのを確認
        foreach($days_next_month as $day)
        {
            $response->assertSeeText($day);
        }

        //翌月の勤怠が表示されているのを確認
        $attendances = Attendance::where('user_id',$this->user->id)->where('date','like', $next_month->copy()->format('Y-m') . '%')->get();

        foreach($attendances as $attendance)
        {
            $day = new Carbon($attendance->date);
            $work_end = new Carbon($attendance->work_end);
            $work_start = new Carbon($attendance->work_start);
            $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
            $resting_time = new Carbon($attendance->resting_time);

            if($attendance->resting_time === null){
                $work_time = new Carbon($work_time);
                $work_time = $work_time->format('H:i');
            }else{
                $work_time = $work_time->diff($resting_time)->format('%H:%I');
            }

            $day = $day->isoFormat('MM/DD(ddd)');
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //勤怠の日付と時刻が順番に表示されているか確認
            $response->assertSeeTextInOrder([
                $day,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }
    //「詳細」を押下すると、その日の勤怠詳細画面に遷移する
    public function test_detail_attendance_button_redirects_to_detail_attendance_page(){
        //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();

        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);

        $response = $this->actingAs($this->user)->get('/attendance/list');
        $uri = 'attendance/' . $attendance->id;
        //勤怠テーブルにレコードがある場合、詳細ボタンを押した際の画面遷移
        //詳細ボタンがあるか確認
        $response->assertSeeInOrder([
            Carbon::parse($attendance->date)->isoFormat('MM/DD(ddd)'),
            '10:00',
            '19:00',
            '01:00',
            '<form',
            'action=',
            $uri,
            '<input',
            'value=',
            $attendance->date,
            '<button',
            '詳細',
            '</button>'
        ],false);

        $uri = 'attendance/' . $attendance->id .'?date=' .$attendance->date;
        $date = new Carbon($attendance->date);

        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name);
        $response->assertSeeTextInOrder([$date->format('Y年'),$date->isoFormat('M月D日')],false);

        //勤怠レコードがない場合(id=0)、詳細ボタンを押した際の画面遷移
        //月末日で確認
        $response = $this->get('/attendance/list');
        $response->assertSeeInOrder([
            Carbon::now()->lastOfMonth()->isoFormat('MM/DD(ddd)'),
            '<form',
            'action=',
            'attendance/0',
            '<input',
            'value=',
            Carbon::now()->lastOfMonth()->format('Y-m-d'),
            '<button',
            '詳細',
            '</button>'
        ],false);

        $url = '/attendance/0?date=' .Carbon::now()->lastOfMonth()->format('Y-m-d');
        $response = $this->get($url);
        $response->assertStatus(200);
        $response->assertSeeText('名前',$this->user->name);
        $response->assertSeeTextInOrder([
            '日付',
            Carbon::now()->lastOfMonth()->format('Y年'),
            Carbon::now()->lastOfMonth()->isoFormat('M月D日')
        ],false);
    }
}
