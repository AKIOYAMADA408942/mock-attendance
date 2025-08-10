<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\AttendanceApplication;
use App\Models\RestApplication;
use App\Models\Rest;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FixDetailAttendanceTest extends TestCase
{
    use  DatabaseMigrations;
    
    //11 勤怠詳細情報修正機能

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->user->email_verified_at = now();
        $this->user->update();


        $this->attendance = Attendance::create([
            'user_id' => $this->user->id,
            'date' => '2025-03-21',
            'work_start' => '09:00:00',
            'work_end' => '19:00:00',
            'resting_time' => '02:00:00',
        ]);
        $this->attendance->remark = '遅刻のため';
        $this->attendance->update();

        $this->rest_first =Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '12:30:00',
            'resting_end' => '13:30:00',
        ]);

        $this->rest_second = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '15:00:00',
            'resting_end' => '16:00:00',
        ]);

        $this->admin = Admin::create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

    }

    //出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される
    public function test_applicate_attendance_validate_work_start_after_work_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;

        $response = $this->actingAs($this->user)->get($uri_get);
        $response->assertStatus(200);
        
        $uri_post = 'attendance/' .$this->attendance->id;
        $data = [
            'work_start' => '18:30',
            'work_end' => '18:00',
        ];

        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertInvalid(['work_end'=>'出勤時間もしくは退勤時間が不適切です。']);
        $this->get($uri_get)->assertSeeText('出勤時間もしくは退勤時間が不適切です。');
    }

    //休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される
    public function test_applicate_attendance_validate_resting_start_after_resting_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;

        $response = $this->actingAs($this->user)->get($uri_get);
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
        $uri_post = 'attendance/' .$this->attendance->id;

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
    public function test_applicate_attendance_validate_resting_end_after_work_end()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;
        $response = $this->actingAs($this->user)->get($uri_get);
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
        $uri_post = 'attendance/' .$this->attendance->id;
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
     public function test_applicate_attendance_validate_remark()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;
        $response = $this->actingAs($this->user)->get($uri_get);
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
        $uri_post = 'attendance/' .$this->attendance->id;
        $response = $this->post($uri_post,$data);
        
        $response->assertStatus(302);
        $response->assertInvalid(['remark'=>'備考を記入してください']);

        $response = $this->get($uri_get);
        $response->assertStatus(200);
        $response->assertSeeText('備考を記入してください');
    }

    //修正申請処理が実行される。
    public function test_correct_applicate_attendance()
    {
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;

        $response = $this->actingAs($this->user)->get($uri_get);
        $response->assertStatus(200);

        //申請前にデータベースにレコードが存在していないことを確認
        $this->assertDatabaseMissing('attendance_applications',[
            'attendance_id' => $this->attendance->id,
            'user_id' => $this->attendance->user->id,
            'new_work_start' => '08:00:00',
            'new_work_end' => '18:00:00',
            'new_resting_time' => '02:00:00',
            'remark' => '遅刻のため',
        ]);
        //修正休憩1レコード
        $this->assertDatabaseMissing('rest_applications',[
            'rest_id' => $this->rest_second->id,
            'new_resting_start' => '12:00:00',
            'new_resting_end' => '13:00:00',
        ]);
        //修正休憩2レコード
        $this->assertDatabaseMissing('rest_applications',[
            'rest_id' => $this->rest_second->id,
            'new_resting_start' => '15:30:00',
            'new_resting_end' => '16:00:00',
        ]);
        //新規修正休憩レコード
        $this->assertDatabaseMissing('rest_applications',[
            'new_resting_start' => '17:00:00',
            'new_resting_end' => '17:30:00',
        ]);

        $data = [
            'date' => $this->attendance->date,
            'work_start' => '08:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'id' => $this->rest_first->id,
                    'resting_start' => '12:00',
                    'resting_end' => '13:00',
                ],
                '2' =>[
                    'id' => $this->rest_second->id,
                    'resting_start' => '15:30',
                    'resting_end' => '16:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '17:00',
                'resting_end' => '17:30',
            ],
            'remark' => '遅刻のため',
            'attendance_id' => $this->attendance->id,
        ];
        $uri_post = 'attendance/' .$this->attendance->id;
        
        //申請処理
        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertRedirect('/stamp_correction_request/list');
        $response = $this->get('/stamp_correction_request/list');
        $response->assertStatus(200);

        //レコードが保存されているか確認
        //修正勤怠レコード
        $this->assertDatabaseHas('attendance_applications',[
            'attendance_id' => $this->attendance->id,
            'user_id' => $this->attendance->user->id,
            'new_work_start' => '08:00:00',
            'new_work_end' => '18:00:00',
            'new_resting_time' => '02:00:00',
            'application_date' => Carbon::now()->format('Y-m-d'),
            'remark' => '遅刻のため',
        ]);
        //修正休憩1レコード
        $this->assertDatabaseHas('rest_applications',[
            'rest_id' => $this->rest_first->id,
            'new_resting_start' => '12:00:00',
            'new_resting_end' => '13:00:00',
        ]);
        //修正休憩2レコード
        $this->assertDatabaseHas('rest_applications',[
            'rest_id' => $this->rest_second->id,
            'new_resting_start' => '15:30:00',
            'new_resting_end' => '16:00:00',
        ]);
        //新規修正休憩レコード
        $this->assertDatabaseHas('rest_applications',[
            'new_resting_start' => '17:00:00',
            'new_resting_end' => '17:30:00',
        ]);
        //ログアウトする
        Auth::guard()->logout();

        //管理者でログインし、申請一覧画面へ申請の表示を確認。
        $response = $this->actingAs($this->admin,'admin')->get('stamp_correction_request/list');
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['承認待ち','test4',$this->attendance->date, '遅刻のため',Carbon::now()->format('Y-m-d'),'詳細'],false);

        //承認画面へ遷移し、表示内容を確認する
        $response = $this->get('stamp_correction_request/approve/1'); //id=1 より
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['名前','test4',],false);
        $response->assertSeeTextInOrder(['日付','2025年','3月21日'],false);
        $response->assertSeeTextInOrder(['出勤・退勤','08:00','18:00'],false);
        $response->assertSeeTextInOrder(['休憩','17:00','17:30'],false);
        $response->assertSeeTextInOrder(['休憩2','12:00','13:00'],false);
        $response->assertSeeTextInOrder(['休憩3','15:30','16:00'],false);
        $response->assertSeeTextInOrder(['備考','遅刻のため'],false);
    }

    //「承認待ち」にログインユーザーが行った申請が全て表示される
    public function test_all_application_attendance_display_list()
    {
        //1件承認勤怠レコード(承認待ち)を追加する
        $other_attendance = Attendance::Create([
            'user_id' => $this->user->id,
            'date' => '2025-03-25',
            'work_start' => '07:00:00',
            'work_end' => '16:00:00',
            'resting_time' => '01:00:00',
        ]);

        $other_application_attendance = AttendanceApplication::create([
            'attendance_id' => $other_attendance->id,
            'new_work_date' => '2025-03-25',
            'user_id' => $this->user->id,
            'new_work_start' => '08:00:00',
            'new_work_end' => '17:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => 'テストテスト',
            'application_date' => '2025-04-21',
        ]);

        $other_applicaiton_rest = RestApplication::create([
            'attendance_application_id' => $other_application_attendance->id,
            'new_resting_start' => '14:00',
            'new_resting_end' => '15:00',
        ]);

        //勤怠詳細から修正申請をする
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;

        $response = $this->actingAs($this->user)->get($uri_get);
        $response->assertStatus(200);

        $data = [
            'date' => $this->attendance->date,
            'work_start' => '08:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'id' => $this->rest_first->id,
                    'resting_start' => '12:00',
                    'resting_end' => '13:00',
                ],
                '2' =>[
                    'id' => $this->rest_second->id,
                    'resting_start' => '15:30',
                    'resting_end' => '16:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '17:00',
                'resting_end' => '17:30',
            ],
            'remark' => '遅刻のため',
            'attendance_id' => $this->attendance->id,
        ];
        $uri_post = 'attendance/' .$this->attendance->id;

        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertRedirect('/stamp_correction_request/list');

        //申請一覧画面に遷移し、「承認待ち」が全て(２件)表示されているかか確認
        $response = $this->get('/stamp_correction_request/list');
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['承認待ち','test4','2025-03-25', 'テストテスト','2025-04-21','詳細'],false);
        $response->assertSeeTextInOrder(['承認待ち','test4',$this->attendance->date, '遅刻のため',Carbon::now()->format('Y-m-d'),'詳細'],false);
    }

    //「承認済み」に管理者が承認した修正申請が全て表示されている
    public function test_all_approval_attendance_display_list()
    {
        //1件承認勤怠レコード(承認ずみ)を追加する
        $other_attendance = Attendance::Create([
            'user_id' => $this->user->id,
            'date' => '2025-03-25',
            'work_start' => '08:00:00',
            'work_end' => '17:00:00',
            'resting_time' => '01:00:00',
            'remark' => 'テストテスト',
        ]);

        $other_application_attendance = AttendanceApplication::create([
            'attendance_id' => $other_attendance->id,
            'new_work_date' => '2025-03-25',
            'user_id' => $this->user->id,
            'new_work_start' => '08:00:00',
            'new_work_end' => '17:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => 'テストテスト',
            'application_date' => '2025-04-21',
            'approval_date' => '2025-04-25',
        ]);
        $other_rest = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $other_attendance->id,
            'resting_start' => '14:00',
            'new_resting_end' => '15:00',
        ]);
        $other_application_rest = RestApplication::create([
            'attendance_application_id' => $other_application_attendance->id,
            'new_resting_start' => '14:00',
            'new_resting_end' => '15:00',
        ]);

        //勤怠詳細から修正申請をする
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;
        $response = $this->actingAs($this->user)->get($uri_get);
        $response->assertStatus(200);
        $data = [
            'date' => $this->attendance->date,
            'work_start' => '08:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'id' => $this->rest_first->id,
                    'resting_start' => '12:00',
                    'resting_end' => '13:00',
                ],
                '2' =>[
                    'id' => $this->rest_second->id,
                    'resting_start' => '15:30',
                    'resting_end' => '16:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '17:00',
                'resting_end' => '17:30',
            ],
            'remark' => '遅刻のため',
            'attendance_id' => $this->attendance->id,
        ];

        $uri_post = 'attendance/' .$this->attendance->id;
        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertRedirect('/stamp_correction_request/list');
        $response = $this->get('/stamp_correction_request/list');

        //一般ユーザーはログアウトし、管理者ユーザーで承認処理をする。
        Auth::logout();
        $response = $this->actingAs($this->admin, 'admin')->post('/stamp_correction_request/approve/2'); //id=2
        $response->assertStatus(302);
        $response->assertRedirect('/stamp_correction_request/list');
        $response = $this->get('/stamp_correction_request/list');

        //管理者をログアウトし、一般ユーザにて承認ずみを確認
        Auth::logout();
        $response = $this->actingAs($this->user)->get('/stamp_correction_request/list?status=approval');
        $response->assertSeeTextInOrder(['承認済み','test4','2025-03-25', 'テストテスト','2025-04-21','詳細'],false);
        $response->assertSeeTextInOrder(['承認済み','test4',$this->attendance->date, '遅刻のため',Carbon::now()->format('Y-m-d'),'詳細'],false);
    }

    //各申請の「詳細」を押下すると申請詳細画面に遷移する
    public function test_pressing_detail_button_redirect_to_detail_application(){
        //1件承認勤怠レコード(承認ずみ)を追加する
        $other_attendance = Attendance::Create([
            'user_id' => $this->user->id,
            'date' => '2025-03-25',
            'work_start' => '08:00:00',
            'work_end' => '17:00:00',
            'resting_time' => '01:00:00',
            'remark' => 'テストテスト',
        ]);

        $other_application_attendance = AttendanceApplication::create([
            'attendance_id' => $other_attendance->id,
            'new_work_date' => '2025-03-25',
            'user_id' => $this->user->id,
            'new_work_start' => '08:00:00',
            'new_work_end' => '17:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => 'テストテスト',
            'application_date' => '2025-04-21',
            'approval_date' => '2025-04-25',
        ]);
        $other_rest = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $other_attendance->id,
            'resting_start' => '14:00',
            'new_resting_end' => '15:00',
        ]);
        $other_application_rest = RestApplication::create([
            'attendance_application_id' => $other_application_attendance->id,
            'new_resting_start' => '14:00',
            'new_resting_end' => '15:00',
        ]);

        //勤怠詳細から修正申請をする
        $uri_get = 'attendance/' .$this->attendance->id .'?date=' .$this->attendance->date;
        $response = $this->actingAs($this->user)->get($uri_get);
        $response->assertStatus(200);
        $data = [
            'date' => $this->attendance->date,
            'work_start' => '08:00',
            'work_end' => '18:00',
            'rests' => [
                '1' => [
                    'id' => $this->rest_first->id,
                    'resting_start' => '12:00',
                    'resting_end' => '13:00',
                ],
                '2' =>[
                    'id' => $this->rest_second->id,
                    'resting_start' => '15:30',
                    'resting_end' => '16:00',
                ],
            ],
            'new_rest' => [
                'resting_start' => '17:00',
                'resting_end' => '17:30',
            ],
            'remark' => '遅刻のため',
            'attendance_id' => $this->attendance->id,
        ];

        $uri_post = 'attendance/' .$this->attendance->id;
        $response = $this->post($uri_post,$data);
        $response->assertStatus(302);
        $response->assertRedirect('/stamp_correction_request/list');
        $response = $this->get('/stamp_correction_request/list');

        //承認待ちの勤怠詳細画面に遷移し、データが表示されているか確認
        $uri_application = 'attendance/' .$this->attendance->id.'?date=' .$this->attendance->date;
        $response = $this->get($uri_application);
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['名前','test4',],false);
        $response->assertSeeTextInOrder(['日付','2025年','3月21日'],false);
        $response->assertSeeTextInOrder(['出勤・退勤','08:00','18:00'],false);
        $response->assertSeeTextInOrder(['休憩','17:00','17:30'],false);
        $response->assertSeeTextInOrder(['休憩2','12:00','13:00'],false);
        $response->assertSeeTextInOrder(['休憩3','15:30','16:00'],false);
        $response->assertSeeTextInOrder(['備考','遅刻のため'],false);
        $response->assertSeeText('* 承認待ちのため修正できません。');

        //承認済みの勤怠詳細画面に遷移し、データが表示されているか確認
        $uri_approve = 'attendance/' .$other_attendance->id.'?date=' .$other_attendance->date;
        $response = $this->get($uri_approve);
        $response->assertStatus(200);
        $response->assertSeeTextInOrder(['名前','test4',],false);
        $response->assertSeeTextInOrder(['日付','2025年','3月25日'],false);
        $response->assertSeeTextInOrder(['出勤・退勤','08:00','17:00'],false);
        $response->assertSeeTextInOrder(['休憩','14:00','15:00'],false);
        $response->assertSeeTextInOrder(['備考','テストテスト'],false);
        $response->assertSeeText('承認済みです。');
    }
}
