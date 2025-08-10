<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Rest;
use App\Models\AttendanceApplication;
use App\Models\RestApplication;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceAdjustmentTest extends TestCase
{
    use DatabaseMigrations;

    // 15 勤怠情報修正機能(管理者)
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

        $this->attendance = attendance::create([
            'user_id' => $this->user->id,
            'date' => '2025-03-21',
            'work_start' => '09:00:00',
            'work_end' => '18:00:00',
            'resting_time' => '01:00:00',
        ]);

        $this->rest = Rest::create([
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '12:30:00',
            'resting_end' => '13:30:00',
        ]);

        $this->attendance_application = AttendanceApplication::create([
            'attendance_id' => $this->attendance->id,
            'user_id' => $this->user->id,
            'new_work_date' => $this->attendance->date,
            'new_work_start' => '10:00:00',
            'new_work_end' => '19:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => '出社時間が遅くなったため',
            'application_date' => '2025-07-19',
        ]);

        $this->rest_application = RestApplication::create([
            'attendance_application_id' => $this->attendance_application->id,
            'rest_id' => $this->rest->id,
            'new_resting_start' => '13:30:00',
            'new_resting_end' => '14:00:00',
        ]);

        $this->rest_application = RestApplication::create([
            'attendance_application_id' => $this->attendance_application->id,
            'rest_id' => null,
            'new_resting_start' => '15:00:00',
            'new_resting_end' => '15:30:00',
        ]);
    }
    //承認待ちの修正申請が全て表示されている
    public function test_display_all_application_attendance()
    {
        //別ユーザーで申請済みの勤怠申請レコードを1件追加
        $other_user = User::create([
            'name' => 'test',
            'email' => 'test@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $other_attendance = attendance::create([
            'user_id' => $other_user->id,
            'date' => '2025-03-25',
            'work_start' => '09:30:00',
            'work_end' => '18:30:00',
            'resting_time' => '01:00:00',
        ]);

        $other_attendance_application = AttendanceApplication::create([
            'attendance_id' => $other_attendance->id,
            'user_id' => $other_user->id,
            'new_work_date' => $other_attendance->date,
            'new_work_start' => '10:30:00',
            'new_work_end' => '19:30:00',
            'new_resting_time' => '01:00:00',
            'remark' => '遅刻のため',
            'application_date' => '2025-07-21',
        ]);

        $response = $this->actingAs($this->admin,'admin')->get('/stamp_correction_request/list');
        $response->assertStatus(200);

        //新しく登録したレコードの情報が表示されているか確認
        $response->assertSeeTextInOrder([
            '承認待ち',
            'test',
            '2025-03-25',
            '遅刻のため',
            '2025-07-21',
            '詳細',
        ],false);

        //setupメソッドで登録したレコードの情報が表示されているか確認
        $response->assertSeeTextInOrder([
            '承認待ち',
            'test4',
            '2025-03-21',
            '出社時間が遅くなったため',
            '2025-07-19',
            '詳細',
        ],false);
    }

    //承認済みの修正申請が全て表示されている。
    public function test_display_all_approval_attendance()
    {
        //別ユーザーで承認済みの勤怠申請レコードを1件追加
        $other_user = User::create([
            'name' => 'test',
            'email' => 'test@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $other_attendance = attendance::create([
            'user_id' => $other_user->id,
            'date' => '2025-03-25',
            'work_start' => '10:30:00',
            'work_end' => '19:30:00',
            'resting_time' => '01:00:00',
        ]);

        $other_attendance_application = AttendanceApplication::create([
            'attendance_id' => $other_attendance->id,
            'user_id' => $other_user->id,
            'new_work_date' => $other_attendance->date,
            'new_work_start' => '10:30:00',
            'new_work_end' => '19:30:00',
            'new_resting_time' => '01:00:00',
            'remark' => '遅刻のため',
            'application_date' => '2025-07-21',
            'approval_date' => '2025-08-03',
        ]);

        //setupメソッドの申請勤怠レコードを承認済みにアップデート
        $this->attendance_application->approval_date = '2025-08-05';
        $this->attendance_application->update();

        $response = $this->actingAs($this->admin,'admin')->get('/stamp_correction_request/list?status=approval');
        $response->assertStatus(200);

        //新しく登録したレコードの情報が表示されているか確認
        $response->assertSeeTextInOrder([
            '承認済み',
            'test',
            '2025-03-25',
            '遅刻のため',
            '2025-07-21',
            '詳細',
        ],false);

        //setupメソッドで登録したレコードの情報が表示されているか確認
        $response->assertSeeTextInOrder([
            '承認済み',
            'test4',
            '2025-03-21',
            '出社時間が遅くなったため',
            '2025-07-19',
            '詳細',
        ],false);
    }

    //修正申請の詳細内容が正しく表示されている
    public function test_detail_attendance_application_correct()
    {
        $uri = 'stamp_correction_request/approve/' .$this->attendance_application->id;

        $response = $this->actingAs($this->admin,'admin')->get($uri);
        $response->assertStatus(200);
        $response->assertSeeTextInOrder([
            '名前',
            'test4',
            '日付',
            '2025年',
            '3月21日',
            '出勤・退勤',
            '10:00',
            '19:00',
            '休憩',
            '13:30',
            '14:00',
            '休憩2',
            '15:00',
            '15:30',
            '備考',
            '出社時間が遅くなったため',
        ],false);
    }

    public function test_correct_amendment_request_approval()
    {
        $response = $this->actingAs($this->admin,'admin');

        //承認処理前の勤怠テーブル、休憩テーブル、申請勤怠テーブル、申請休憩テーブルのレコードを確認
        $this->assertDatabaseHas('attendances',[
            'user_id' => $this->user->id,
            'date' => '2025-03-21',
            'work_start' => '09:00:00',
            'work_end' => '18:00:00',
            'resting_time' => '01:00:00',
        ]);
        $this->assertDatabaseHas('rests',[
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '12:30:00',
            'resting_end' => '13:30:00',
        ]);
        $this->assertDatabaseHas('attendance_applications',[
            'attendance_id' => $this->attendance->id,
            'user_id' => $this->user->id,
            'new_work_date' => $this->attendance->date,
            'new_work_start' => '10:00:00',
            'new_work_end' => '19:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => '出社時間が遅くなったため',
            'application_date' => '2025-07-19',
            'approval_date' => null,
        ]);
        $this->assertDatabaseHas('rest_applications',[
            'attendance_application_id' => $this->attendance_application->id,
            'rest_id' => $this->rest->id,
            'new_resting_start' => '13:30:00',
            'new_resting_end' => '14:00:00',
        ]);
        $this->assertDatabaseHas('rest_applications',[
            'attendance_application_id' => $this->attendance_application->id,
            'rest_id' => null,
            'new_resting_start' => '15:00:00',
            'new_resting_end' => '15:30:00',
        ]);

        //承認処理をする
        $uri = 'stamp_correction_request/approve/' .$this->attendance_application->id;

        $response = $this->post($uri);
        $response->assertRedirect('/stamp_correction_request/list');

        $response = $this->get('/stamp_correction_request/list');
        $response->assertStatus(200);

        $this->assertDatabaseHas('attendances',[
            'user_id' => $this->user->id,
            'date' => '2025-03-21',
            'work_start' => '10:00:00', //09:00:00 から変更
            'work_end' => '19:00:00', // 18:00:00 から変更
            'resting_time' => '01:00:00',
        ]);
        $this->assertDatabaseHas('rests',[
            'user_id' => $this->user->id,
            'attendance_id' => $this->attendance->id,
            'resting_start' => '13:30:00',//12:30:00 から変更
            'resting_end' => '14:00:00', // 14:30:00 から変更
        ]);

         $this->assertDatabaseHas('rests',[
            'id' => '2', //新しいIDが発行される
            'attendance_id' => $this->attendance->id,
            'resting_start' => '15:00:00',
            'resting_end' => '15:30:00',
        ]);

        $this->assertDatabaseHas('attendance_applications',[
            'attendance_id' => $this->attendance->id,
            'user_id' => $this->user->id,
            'new_work_date' => $this->attendance->date,
            'new_work_start' => '10:00:00',
            'new_work_end' => '19:00:00',
            'new_resting_time' => '01:00:00',
            'remark' => '出社時間が遅くなったため',
            'application_date' => '2025-07-19',
            'approval_date' => Carbon::now()->toDateString(), // nullから更新
        ]);
        $this->assertDatabaseHas('rest_applications',[
            'attendance_application_id' => $this->attendance_application->id,
            'rest_id' => '2', //新しいIDが発行される
            'new_resting_start' => '15:00:00',
            'new_resting_end' => '15:30:00',
        ]);
    }
}