<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Status;
use App\Models\Attendance;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AttendanceWorkOutTest extends TestCase
{
    use DatabaseMigrations;

    //8 退勤機能

    //退勤ボタンが正しく機能する
    public function test_correct_work_out()
    {
        $user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $user->email_verified_at = now();
        $user->update();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::now()->format('Y-m-d'),
            'work_start' => Carbon::now()->format('H:i:s'),
        ]);
        $status = Status::create([
            'user_id' => $user->id,
            'attendance_id' => $attendance->id,
            'user_status' => '出勤中',
        ]);

        $this->travel(1)->minutes();
        $response = $this->actingAs($user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');
        $response->assertSeeInOrder(['<button','退勤','</button>'],false);

        $now = Carbon::now();

        $response = $this->post('/work_end');
        $response->assertRedirect('/attendance');
        $response = $this->get('attendance');
        $response->assertStatus(200);
        $response->assertSeeText('退勤済');
        $response->assertSeeText('お疲れ様でした');
        
        $this->assertDatabaseHas('attendances',[
            'user_id' => $attendance->user->id,
            'date' => $attendance->date,
            'work_start' => $attendance->work_start,
            'work_end' => $now->format('H:i:00'),
        ]);

        $this->assertDatabaseHas('statuses',[
            'user_id' => $user->id,
            'user_status' => '退勤済',
            'attendance_id' => null,
            'rest_id' => null,
        ]);

    }

    //退勤時刻が勤怠一覧画面で確認できる
    public function test_display_work_out_time()
    {
        $user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $user->email_verified_at = now();
        $user->update();

        $status = Status::create([
            'user_id' => $user->id,
            'user_status' => '退勤済',
        ]);

        $response = $this->actingAs($user)->get('/attendance');
        $response->assertStatus(200);
        $response = $this->post('work_start');
        $response = $this->get('/attendance');

        $this->travel(1)->minutes();
        $response = $this->post('work_end');
        $response = $this->get('/attendance');

        $date = Carbon::now();
        $today = $date->copy()->isoFormat('MM/DD(ddd)');
        $attendance = Attendance::where('user_id', $user->id)->where('date', $date->format('Y-m-d'))->first();
        $work_start = new Carbon($attendance->work_start);
        $work_end = new Carbon($attendance->work_end);

        $response = $this->get('/attendance/list');
        $response->assertSeeTextInOrder([$today, $work_start->format('H:i'), $work_end->format('H:i'), null,'00:01'],false);
    }
}
