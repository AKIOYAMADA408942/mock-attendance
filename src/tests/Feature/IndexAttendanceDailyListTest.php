<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Admin;
use App\Models\Attendance;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class IndexAttendanceDailyListTest extends TestCase
{
    use DatabaseMigrations;

    //12 勤怠一覧情報取得機能

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        User::factory()->count(30)->create();

        //昨日、今日、明日の勤怠レコードを登録
        $date = Carbon::yesterday();
        $users = User::all();

        foreach($users as $user){
            for($i=1; $i<=3; $i++){
                Attendance::create([
                    'user_id' => $user->id,
                    'date' => $date->copy()->toDateString(),
                    'work_start' => '09:00:00',
                    'work_end' => '18:00:00',
                    'resting_time' => '01:00:00',
                ]);
                $date->addDay();
            }
            $date = Carbon::yesterday();
        }
    }
    //その日なされた全ユーザーの勤怠情報が正確に確認できる
    public function test_daily_attendance_display_all_users()
    {
        $users = User::all();
        $today = Carbon::today()->toDateString();
        $attendances = Attendance::where('date',$today)->get();
        $response = $this->actingAs($this->admin,'admin')->get('/admin/attendance/list');
        $response->assertStatus(200);

        //全てのユーザの名前が表示されていることの確認
        foreach($users as $user){
            $response->assertSeeText($user->name);
        }
        
        //本日の勤怠が表示されているか確認
        foreach($attendances as $attendance){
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

            $user_name = $attendance->user->name;
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //ユーザー毎の勤怠が表示されているか確認
            $response->assertSeeTextInOrder([
                $user_name,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }

    //遷移した際に現在の日付が表示される
    public function test_display_current_date()
    {
        $search_date = Carbon::now()->isoFormat('Y年M月D日');

        $response = $this->actingAs($this->admin,'admin')->get('/admin/attendance/list');
        $response->assertStatus(200);
        $response->assertSeeText($search_date . 'の勤怠');
    }

    //「前日」を押下した時に前の日の勤怠情報が表示される
    public function test_previous_day_in_attendance()
    {
        $yesterday = Carbon::yesterday();

        $response = $this->actingAs($this->admin,'admin')->get('/admin/attendance/list');
        $response->assertStatus(200);
        //前日のボタン表示および前日の日付を確認
        $response->assertSeeInOrder(['<input','value',$yesterday->copy()->format('Y-m-d'),'<button','前日','</button>'], false);

        $uri = 'admin/attendance/list?search_date=' .$yesterday->copy()->format('Y-m-d');
        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($yesterday->copy()->isoFormat('Y年M月D日') . 'の勤怠' );
        $response->assertSeeInOrder(['<input','value',$yesterday->copy()->subDay()->format('Y-m-d'),'<button','前日','</button>'], false);

         //全てのユーザーの名前が表示されているのを確認
         $users = User::all();
        foreach($users as $user)
        {
            $response->assertSeeText($user->name);
        }

        //昨日の勤怠が表示されているのを確認
        $attendances = Attendance::where('date',$yesterday->copy()->format('Y-m-d'))->get();

        foreach($attendances as $attendance)
        {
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
            
            $user_name = $attendance->user->name;
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //各ユーザーの勤怠時刻が順番に表示されているか確認
            $response->assertSeeTextInOrder([
                $user_name,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }

    //「翌日」を押下した時に次の日の勤怠情報が表示される
    public function test_next_day_in_attendance()
    {
        $tomorrow = Carbon::tomorrow();

        $response = $this->actingAs($this->admin,'admin')->get('/admin/attendance/list');
        $response->assertStatus(200);
        //翌日のボタン表示および翌日の日付を確認
        $response->assertSeeInOrder(['<input','value',$tomorrow->copy()->format('Y-m-d'),'<button','翌日','</button>'], false);

        $uri = 'admin/attendance/list?search_date=' .$tomorrow->copy()->format('Y-m-d');
        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($tomorrow->copy()->isoFormat('Y年M月D日') . 'の勤怠' );
        $response->assertSeeInOrder(['<input','value',$tomorrow->copy()->addDay()->format('Y-m-d'),'<button','翌日','</button>'], false);

         //全てのユーザーの名前が表示されているのを確認
         $users = User::all();
        foreach($users as $user)
        {
            $response->assertSeeText($user->name);
        }

        //明日の勤怠が表示されているのを確認
        $attendances = Attendance::where('date',$tomorrow->copy()->format('Y-m-d'))->get();

        foreach($attendances as $attendance)
        {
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
            
            $user_name = $attendance->user->name;
            $work_start = $attendance->work_start === null? null : $work_start->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : $work_end->toTimeString('minute');
            $resting_time = $attendance->resting_time === null? null : $resting_time->toTimeString('minute');
            $work_time = $attendance->work_end === null || $attendance->work_start === null? null : $work_time;

            //各ユーザーの勤怠時刻が順番に表示されているか確認
            $response->assertSeeTextInOrder([
                $user_name,
                $work_start,
                $work_end,
                $resting_time,
                $work_time,
            ], false);
        }
    }
}
