<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Rest;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminGetAndFixDetailAttendanceTest extends TestCase
{
    use DatabaseMigrations;

    // 13  勤怠詳細情報取得・修正機能(管理者)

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

        $this->attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => '2025-03-21',
            'work_start' => '09:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '02:00:00',
        ]);
        $this->attendance->remark = '遅刻のため';
        $this->attendance->update();

        Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '12:30:00',
            'resting_end' => '13:30:00',
        ]);

        Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '15:00:00',
            'resting_end' => '16:00:00',
        ]);
    }

    //勤怠詳細画面に表示されるデータが選択したものになっている。
    public function test_display_correct_detail_attendance()
    {
        $uri = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date. '&user_id=' .$this->attendance->user_id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri);
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['名前','test4'],false);
        $response->assertSeeInOrder(['出勤・退勤','09:00','19:00'],false);
        $response->assertSeeInOrder(['休憩','12:30','13:30'],false);
        $response->assertSeeInOrder(['休憩2','15:00','16:00'],false);
        $response->assertSeeText('休憩3');
        $response->assertSeeInOrder(['備考','遅刻のため'],false);
    }

    //出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される
    public function test_fix_attendance_validate_work_start_after_work_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date. '&user_id=' .$this->attendance->user_id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri_get);
        $response->assertStatus(200);
        
        $uri_post = 'attendance/admin/' .$this->attendance->id;
        $data = [
            'work_start' => '18:30',
            'work_end' => '18:00',
        ];

        $response = $this->post($uri_post, $data);
        $response->assertStatus(302);
        $response->assertInvalid(['work_end'=>'出勤時間もしくは退勤時間が不適切です。']);

        $this->get($uri_get)->assertSeeText('出勤時間もしくは退勤時間が不適切です。');
    }
    //休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される
    public function test_fix_attendance_validate_resting_start_after_resting_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date. '&user_id=' .$this->attendance->user_id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri_get);
        $response->assertStatus(200);
        
        $data = [
            'work_start' => '09:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'resting_start' => '18:30',
                    'resting_end' => '18:45',
                ],
            ],

            'new_rest' => [
                'resting_start' => '19:00',
                'resting_end' => '20:00'
            ]
        ];
        $uri_post = 'attendance/admin/' .$this->attendance->id;

        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertInvalid(['rests.1.resting_start'=>'休憩開始時間が勤務時間外です。']);
        $response->assertInvalid(['new_rest.resting_start'=>'新規休憩開始時間が勤務時間外です。']);

        $response = $this->get($uri_get);
        $response->assertStatus(200);
        $response->assertSeeText('休憩開始時間が勤務時間外です。');
        $response->assertSeeText('新規休憩開始時間が勤務時間外です。');
    }
    //休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される
    public function test_fix_attendance_validate_resting_end_after_work_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date. '&user_id=' .$this->attendance->user_id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri_get);
        $response->assertStatus(200);
        
        $data = [
            'work_start' => '09:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'resting_start' => '17:00',
                    'resting_end' => '19:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '16:00',
                'resting_end' => '19:00',
            ]
        ];
        $uri_post = 'attendance/admin/' .$this->attendance->id;

        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertInvalid(['rests.1.resting_end'=>'休憩終了時間が勤務時間外です。']);
        $response->assertInvalid(['new_rest.resting_end'=>'新規休憩終了時間が勤務時間外です。']);

        $response = $this->get($uri_get);
        $response->assertStatus(200);
        $response->assertSeeText('休憩終了時間が勤務時間外です。');
        $response->assertSeeText('新規休憩終了時間が勤務時間外です');
    }
    //備考が未入力の場合のエラーメッセージが表示される。
     public function test_fix_attendance_validate_remark()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date. '&user_id=' .$this->attendance->user_id;

        $response = $this->actingAs($this->admin, 'admin')->get($uri_get);
        $response->assertStatus(200);
        
        $data = [
            'work_start' => '09:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'resting_start' => '17:00',
                    'resting_end' => '19:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '16:00',
                'resting_end' => '19:00',
            ],
            'remark' => '',
        ];
        $uri_post = 'attendance/admin/' .$this->attendance->id;

        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertInvalid(['remark'=>'備考を記入してください']);
        
        $response = $this->get($uri_get);
        $response->assertStatus(200);
        $response->assertSeeText('備考を記入してください');
    }
}
