<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Status;
use App\Models\Attendance;
use App\Models\Rest;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceRestTest extends TestCase
{
    use DatabaseMigrations;

    //7 休憩機能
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

        $this->attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => Carbon::now()->format('Y-m-d'),
            'work_start' => Carbon::now()->format('H:i:s'),
        ]);
        $this->status = Status::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'user_status' => '出勤中',
        ]);
    }

    //休憩ボタンが正しく機能する
    public function test_correct_rest_start()
    {
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');
        $response->assertSeeInOrder(['<button','休憩入','</button>'],false);

        $now = Carbon::now();
        $response = $this->post('/rest_start');
        $this->assertDatabaseHas('rests',[
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => $now->format('H:i:00'),
        ]);
        $rest = Rest::where('attendance_id', $this->attendance->id)->first();
        $this->assertDatabaseHas('statuses',[
            'user_id' => $this->user->id,
            'user_status' => '休憩中',
            'attendance_id' => $this->attendance->id,
            'rest_id' => $rest->id,
        ]);

        $response->assertRedirect('/attendance');
        $response = $this->get('attendance');
        $response->assertStatus(200);
        $response->assertSeeText('休憩中');
    }

    //休憩ボタンは1日に何回でもできる
    public function test_rest_start_can_take_many_times_per_day()
    {
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');

        //1回目の休憩開始と休憩終了
        $response = $this->post('/rest_start');
        $response = $this->post('/rest_end');
        $this->assertDatabaseCount('rests',1);

        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩入','</button>'],false);

        //2回目の休憩開始
        $response = $this->post('/rest_start');
        $this->assertDatabaseCount('rests',2);
        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩戻','</button>'],false);
    }

    //休憩戻ボタンが正しく機能する
    public function test_correct_rest_end()
    {
        $response = $this->actingAs($this->user)->get('/attendance');
        $response = $this->post('/rest_start');
        $response = $this->get('attendance');
        $response->assertSeeText('休憩中');
        $response->assertSeeInOrder(['<button','休憩戻','</button>'],false);

        $user_status = Status::where('user_id', $this->user->id)->first();
        $this->assertDatabaseHas('statuses',[
            'user_id' => $this->user->id,
            'user_status' => '休憩中',
            'attendance_id' => $this->attendance->id,
            'rest_id' => $user_status->rest_id,
        ]);

        $response = $this->post('/rest_end');
        $now = Carbon::now();
        $this->assertDatabaseHas('rests',[
            'id' => $user_status->rest_id,
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_end' => $now->format('H:i:00'),
        ]);

        $this->assertDatabaseHas('statuses',[
            'user_id' => $this->user->id,
            'user_status' => '出勤中',
            'attendance_id' => $this->attendance->id,
            'rest_id' => null,
        ]);

        $response->assertRedirect('/attendance');
        $response = $this->get('attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');
        $response->assertSeeInOrder(['<button','休憩入','</button>'],false);
    }

    //休憩戻は1日に何回でもできる
    public function test_rest_end_can_take_many_times_per_day(){
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);
        $response->assertSeeText('出勤中');

        //1回目の休憩開始と休憩終了
        $response = $this->post('/rest_start');
        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩戻','</button>'],false);
        $response = $this->post('/rest_end');
        $this->assertDatabaseCount('rests',1);
        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩入','</button>'],false);

        //2回目の休憩開始
        $response = $this->post('/rest_start');
        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩戻','</button>'],false);

        //2回目の休憩戻り
        $response = $this->post('/rest_end');
        $this->assertDatabaseCount('rests',2);
        $response = $this->get('/attendance');
        $response->assertSeeInOrder(['<button','休憩入','</button>'],false);
    }

    //休憩時刻が勤怠一覧画面で確認できる
     public function test_display_work_time()
    {
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);

        $date = Carbon::now();
        $today = $date->copy()->isoFormat('MM/DD(ddd)');
        $work_start = new Carbon($this->attendance->work_start);

        $response = $this->post('/rest_start');

        $this->travel(1)->minutes();
        $response = $this->post('/rest_end');
        $this->assertDatabaseHas('attendances',[
            'id' => $this->attendance->id,
            'date' => $this->attendance->date,
            'work_start' => $this->attendance->work_start,
            'resting_time' => '00:01:00',

        ]);
    
        $response = $this->get('/attendance');
        $response = $this->get('/attendance/list');
        $response->assertSeeTextInOrder([$today,$work_start->format('H:i'),null,'00:01'],false);
    }
}
