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

class AttendanceStatusTest extends TestCase
{
    use DatabaseMigrations;

    //5 ステータス確認機能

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

    //勤務外の場合、勤怠ステータスが正しく表示される
    public function test_status_off_the_clock()
    {
        //ステータスが勤務外のとき
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);

        $response->assertSeeText('勤務外');
    }

    //出勤中の場合、勤怠ステータスが正しく表示される
    public function test_status_work()
    {
        //ステータスが出勤中のとき
        $this->status->user_status = '出勤中';
        $this->status->update();
        $response = $this->actingAs($this->user)->get('/attendance');

        $response->assertSeeText('出勤中');
    }

    //休憩中の場合、勤怠ステータスが正しく表示される
    public function test_status_rest()
    {
        //ステータスが休憩中のとき
        $this->status->user_status = '休憩中';
        $this->status->update();

        $response = $this->actingAs($this->user)->get('/attendance');

        $response->assertSeeText('休憩中');
    }

    //退勤済の場合、勤怠ステータスが正しく表示される
    public function test_status_off_work()
    {
        $this->status->user_status = '退勤済';
        $this->status->update();

        //退勤済みのため、ログインユーザーの本日の勤怠レコードを作成済みにする
        Attendance::create([
            'user_id' => $this->user->id,
            'date' => Carbon::now()->format('Y-m-d'),
            'work_start' => '09:00',
            'work_end' => '18:00',
            'resting_time' => '01:00',
        ]);

        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertSeeText('退勤済');
    }
}
