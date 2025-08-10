<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Admin;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GetUserInformationTest extends TestCase
{
    use DatabaseMigrations;

    //14 ユーザー情報取得機能

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        User::factory()->count(30)->create();
    }

    //管理者ユーザーが全一般ユーザーの「氏名」「メールアドレス」を確認できる
    public function test_get_all_user_information()
    {
        $users = User::all();

        $response = $this->actingAs($this->admin,'admin')->get('/admin/staff/list');
        $response->assertStatus(200);
        
        foreach($users as $user){
            //全一般ユーザーのメールアドレス、氏名が表示されているか確認
            $response->assertSeeTextInOrder([$user->name,$user->email,'詳細'],false);

            //詳細ボタンのリンク先が正しいか確認
            $url = '/admin/attendance/staff/' .$user->id;
            $response->assertSeeInOrder([$user->name,'<a','href=',$url,'</a>'],false);
        }
    }

    //ユーザの勤怠情報が正しく表示される
    public function test_correct_attendance_in_user()
    {
        //今月の勤怠を登録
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

        $uri = '/admin/attendance/staff/' .$this->user->id;
        $response = $this->actingAs($this->admin,'admin')->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name .'さんの勤怠');
        $response->assertSeeText(Carbon::now()->format('Y/m'));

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

    //「先月」を押下した時に表示月の前月情報が表示される
    public function test_display_user_attendance_clicking_last_month_button()
    {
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
        $uri_this_month = '/admin/attendance/staff/' .$this->user->id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri_this_month);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name .'さんの勤怠');
        $response->assertSeeText(Carbon::now()->format('Y/m'));
        $response->assertSeeInOrder(['<input','value',$last_month->copy()->format('Y-m'),'<button','先月','</button>'], false);

        $search_month = $last_month->copy()->format('Y/m');
        $uri_last_month = 'admin/attendance/staff/' .$this->user->id .'?search_date=' .$last_month->copy()->format('Y-m');

        $response = $this->get($uri_last_month);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name .'さんの勤怠');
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

    //「翌月」を押下した時に表示月の前月情報が表示される
    public function test_display_user_attendance_clicking_next_month_button()
    {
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
        $uri_this_month = '/admin/attendance/staff/' .$this->user->id;
        
        $response = $this->actingAs($this->admin, 'admin')->get($uri_this_month);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name .'さんの勤怠');
        $response->assertSeeText(Carbon::now()->format('Y/m'));
        $response->assertSeeInOrder(['<input','value',$next_month->copy()->format('Y-m'),'<button','翌月','</button>'], false);

        $search_month = $next_month->copy()->format('Y/m');
        $uri_next_month = 'admin/attendance/staff/' .$this->user->id .'?search_date=' .$next_month->copy()->format('Y-m');

        $response = $this->get($uri_next_month);
        $response->assertStatus(200);
        $response->assertSeeText($search_month);
        $response->assertSeeText($this->user->name .'さんの勤怠');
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
    public function test_clicking_detail_attendance_button_redirects_to_detail_attendance_page()
    {
        //今月の初日の日に勤怠データを登録する
        $date = Carbon::now()->startOfMonth();

        $attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => $date->copy()->format('Y-m-d'),
            'work_start' => '10:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '01:00:00'
        ]);

        $uri_this_month = 'admin/attendance/staff/' . $this->user->id;
        $response = $this->actingAs($this->admin, 'admin')->get($uri_this_month);
        $uri_attendance = 'attendance/' .$attendance->id;
        
        //勤怠テーブルにレコードがある場合、詳細ボタンを押した際の画面遷移
        //詳細ボタンがあるか確認
        $response->assertSeeInOrder([
            Carbon::parse($attendance->date)->isoFormat('MM/DD(ddd)'),
            '10:00',
            '19:00',
            '01:00',
            '<form',
            'action=',
            $uri_attendance,
            '<input',
            'name=',
            'date',
            'value=',
            $attendance->date,
            '<input',
            'name=',
            'user_id',
            'value=',
            $this->user->id,
            '<button',
            '詳細',
            '</button>'
        ],false);

        $uri = 'attendance/' . $attendance->id .'?date=' .$attendance->date .'&user_id=' .$this->user->id;
        $date = new Carbon($attendance->date);

        $response = $this->get($uri);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name);
        $response->assertSeeTextInOrder([$date->format('Y年'),$date->isoFormat('M月D日')],false);

        //勤怠レコードがない場合(id=0)、月末日の詳細ボタンを押した際の画面遷移
        $response = $this->get($uri_this_month);
        //詳細ボタンがあるか確認
        $response->assertSeeInOrder([
            Carbon::now()->lastOfMonth()->isoFormat('MM/DD(ddd)'),
            '<form',
            'action=',
            'attendance/0',
            '<input',
            'name=',
            'date',
            'value=',
            Carbon::now()->lastOfMonth()->format('Y-m-d'),
            'name=',
            'user_id',
            'value=',
            $this->user->id,
            '<button',
            '詳細',
            '</button>',
        ],false);

        
        $url = '/attendance/0?date=' .Carbon::now()->lastOfMonth()->format('Y-m-d') .'&user_id=' .$this->user->id;
        $response = $this->get($url);
        $response->assertStatus(200);
        $response->assertSeeText($this->user->name);
        $response->assertSeeTextInOrder([
            '日付',
            Carbon::now()->lastOfMonth()->format('Y年'),
            Carbon::now()->lastOfMonth()->isoFormat('M月D日'),
        ],false);
    }
}
