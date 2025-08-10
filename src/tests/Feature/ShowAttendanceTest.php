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

class ShowAttendanceTest extends TestCase
{
    use DatabaseMigrations;

    //10 勤怠一覧情報取得機能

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
    //勤怠詳細画面の「名前」がログインユーザーの氏名になっている
    public function test_correct_user(){
         //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();
        
        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);
        
        $uri = 'attendance/' .$attendance->id .'?date=' .$attendance->date;
        $response = $this->actingAs($this->user)->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name);
        $response->assertSeeTextInOrder(['名前',$this->user->name,],false);
    }
    //勤怠詳細画面の「日付」が選択した日付になっている。
    public function test_correct_date(){
         //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();

        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);

        $attendance_date = new Carbon($attendance->date);
        $year = $attendance_date->copy()->format('Y年');
        $month_and_day = $attendance_date->copy()->isoFormat('M月D日');
        $uri = 'attendance/' .$attendance->id .'?date=' .$attendance->date;
        $response = $this->actingAs($this->user)->get($uri);
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['日付',$year,$month_and_day],false);
    }
    //「出勤・退勤」にて記載されている時間がログインユーザーの打刻と一致している
    public function test_correct_work_time(){
         //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();

        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);

        $work_start = new Carbon($attendance->work_start);
        $work_end = new Carbon($attendance->work_end);
        $uri = 'attendance/' .$attendance->id .'?date=' .$attendance->date;
        $response = $this->actingAs($this->user)->get($uri);
        $response->assertStatus(200);
        $response->assertSeeInOrder(['出勤・退勤','<input',$work_start->format('H:i'),'<input',$work_end->format('H:i')],false);
    }
    //「休憩」にて記されている時間がログインユーザーの打刻と一致している
    public function test_correct_rest_time(){
         //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();

        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);

        $rest_first = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $attendance->id,
            'resting_start' => '12:30:00',
            'resting_end' => '13:00:00',
        ]);

        $rest_second = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $attendance->id,
            'resting_start' => '15:00:00',
            'resting_end' => '15:30:00',
        ]);

        $resting_start_first = new Carbon($rest_first->resting_start);
        $resting_end_first = new Carbon($rest_first->resting_end);

        $resting_start_second = new Carbon($rest_second->resting_start);
        $resting_end_second = new Carbon($rest_second->resting_end);
        $uri = 'attendance/' .$attendance->id .'?date=' .$attendance->date;
        $response = $this->actingAs($this->user)->get($uri);
        $response->assertStatus(200);
        $response->assertSeeInOrder(['休憩','<input',$resting_start_first->format('H:i'),'<input',$resting_end_first->format('H:i')],false);
        $response->assertSeeInOrder(['休憩','<input',$resting_start_second->format('H:i'),'<input',$resting_end_second->format('H:i')],false);
    }

}
