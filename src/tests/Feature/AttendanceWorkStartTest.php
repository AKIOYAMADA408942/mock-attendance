<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Status;
use App\Models\Attendance;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceWorkStartTest extends TestCase
{
    use DatabaseMigrations;

    //6 出勤機能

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

        $this->status = Status::create([
            'user_id' => $this->user->id,
            'user_status' => '勤務外',
        ]);
    }
    
    //出勤ボタンが正しく機能する
    public function test_correct_work_start()
    {
         //ステータスが勤務外と出勤ボタンの表示確認
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('勤務外');
        $response->assertSeeText('出勤');

        //出勤ボタンを押したら、ステータステーブルの更新と勤怠テーブルのレコードの作成を確認
        $date = Carbon::now();
        $response = $this->post('/work_start');
        $this->assertDatabaseHas('attendances',[
            'user_id' => $this->user->id,
            'date' => $date->format('Y-m-d'),
            'work_start' => $date->format('H:i:00'),
        ]);

        $attendance = Attendance::where('user_id', $this->user->id)->where('date', $date->format('Y-m-d'))->first();
        $this->assertDatabaseHas('statuses',[
            'user_id' => $this->user->id,
            'user_status' => '出勤中',
            'attendance_id' => $attendance->id,
        ]);

        //リダイレクト先の確認およびリダイレクト後のステータス表示の確認
        $response->assertRedirect('/attendance');
        $response = $this->get('attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');
    }

    //出勤は1日1回のみできる
    public function test_only_once_day_work_start()
    {
        //本日分の勤怠レコードとステータスを退勤済みに変更
        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => Carbon::now()->format('Y-m-d'),
            'work_start' => '09:00:00',
            'work_end' => '18:00:00',
            'resting_time' => '01:00:00',
        ]);
        $this->status->user_status = '退勤済';
        $this->status->update();
        
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('退勤済');
        $response->assertSeeText('お疲れ様でした');
        $response->assertDontSee('/work_start'); //出勤の処理を行うURLの表示の有無で確認
    }
    
    //出勤時間が勤怠一覧画面で確認できる
    public function test_display_work_start_time()
    {
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);

        $response = $this->post('/work_start');

        $date = Carbon::now();
        $today = $date->copy()->isoFormat('MM/DD(ddd)');
        $attendance = Attendance::where('user_id', $this->user->id)->where('date', $date->format('Y-m-d'))->first();

        $response = $this->get('/attendance');
        $response = $this->get('/attendance/list');
        $response->assertSeeTextInOrder([$today,$date->format('H:i')],false);
    }
}
